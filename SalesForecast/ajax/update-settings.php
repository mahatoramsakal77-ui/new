<?php
include "../includes/db.php";
include "../includes/session.php";

if (!isAdmin()) {
    http_response_code(403);
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode(["status"=>"error","message"=>"Administrator permission is required."]);
    exit;
}
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status'=>'error','message'=>'Invalid request. Please try again.']); exit;
}

$company_name = trim((string)($_POST['company_name'] ?? ''));
$currency = trim((string)($_POST['currency'] ?? ''));
$date_format = trim((string)($_POST['date_format'] ?? ''));
$timezone = trim((string)($_POST['timezone'] ?? ''));
$items_per_page = (int)($_POST['items_per_page'] ?? 10);
$enable_notifications = isset($_POST['enable_notifications']) ? 1 : 0;
$maintenance_mode = isset($_POST['maintenance_mode']) ? 1 : 0;
$company_phone = trim((string)($_POST['company_phone'] ?? ''));
$company_email = trim((string)($_POST['company_email'] ?? ''));
$company_address = trim((string)($_POST['company_address'] ?? ''));
$tax = trim((string)($_POST['tax'] ?? '0'));

$length = function($s){ return strlen($s); };
if ($company_name === '') { echo json_encode(['status'=>'error','field'=>'company_name','message'=>'System name is required.']); exit; }
if ($length($company_name) < 2 || $length($company_name) > 150 || !preg_match('/\p{L}/u', $company_name)) { echo json_encode(['status'=>'error','field'=>'company_name','message'=>'Please enter a valid system name.']); exit; }
$validCurrencies = ['INR (₹)','USD ($)','NPR (Rs.)','EUR (€)','GBP (£)'];
if (!in_array($currency,$validCurrencies,true)) { echo json_encode(['status'=>'error','field'=>'currency','message'=>'Please select a valid currency.']); exit; }
$validFormats = ['d/m/Y','m/d/Y','Y-m-d','d M, Y'];
if (!in_array($date_format,$validFormats,true)) { echo json_encode(['status'=>'error','field'=>'date_format','message'=>'Please select a valid date format.']); exit; }
$validTimezones = ['Asia/Kolkata','Asia/Kathmandu','Asia/Dubai','UTC','Asia/Singapore'];
if (!in_array($timezone,$validTimezones,true)) { echo json_encode(['status'=>'error','field'=>'timezone','message'=>'Please select a valid time zone.']); exit; }
if (!in_array($items_per_page,[5,10,20,50,100],true)) { echo json_encode(['status'=>'error','field'=>'items_per_page','message'=>'Please select a valid items-per-page value.']); exit; }
if ($company_phone !== '' && !preg_match('/^(?:\+977)?9[678]\d{8}$/',$company_phone)) { echo json_encode(['status'=>'error','field'=>'company_phone','message'=>'Please enter a valid mobile number, e.g. 9812345678.']); exit; }
if ($company_email !== '' && !filter_var($company_email,FILTER_VALIDATE_EMAIL)) { echo json_encode(['status'=>'error','field'=>'company_email','message'=>'Please enter a valid email address, e.g. name@example.com.']); exit; }
if ($length($company_address) > 500) { echo json_encode(['status'=>'error','field'=>'company_address','message'=>'Please enter a shorter company address.']); exit; }
if ($tax === '' || !is_numeric($tax) || (float)$tax < 0 || (float)$tax > 100) { echo json_encode(['status'=>'error','field'=>'tax','message'=>'Please enter a tax rate between 0 and 100.']); exit; }
$taxValue = (float)$tax;

$baseCols = ['company_name','currency','date_format','timezone'];
$optional = [];
foreach (['items_per_page','enable_notifications','maintenance_mode','company_phone','company_email','company_address','tax'] as $c) {
    $optional[$c] = columnExists($conn,'settings',$c);
}

$check = mysqli_query($conn,'SELECT setting_id FROM settings WHERE setting_id = 1 LIMIT 1');
if (!$check) { echo json_encode(['status'=>'error','message'=>'Unable to load settings. Please try again.']); exit; }

if (mysqli_num_rows($check) > 0) {
    $fields = ['company_name'=>$company_name,'currency'=>$currency,'date_format'=>$date_format,'timezone'=>$timezone];
    if ($optional['items_per_page']) $fields['items_per_page']=$items_per_page;
    if ($optional['enable_notifications']) $fields['enable_notifications']=$enable_notifications;
    if ($optional['maintenance_mode']) $fields['maintenance_mode']=$maintenance_mode;
    if ($optional['company_phone']) $fields['company_phone']=$company_phone;
    if ($optional['company_email']) $fields['company_email']=$company_email;
    if ($optional['company_address']) $fields['company_address']=$company_address;
    if ($optional['tax']) $fields['tax']=$taxValue;

    $sets=[]; $types=''; $values=[];
    foreach($fields as $k=>$v){ $sets[]="$k = ?"; $types .= is_int($v)?'i':(is_float($v)?'d':'s'); $values[]=$v; }
    $sql='UPDATE settings SET '.implode(', ',$sets).' WHERE setting_id = 1';
    $stmt=mysqli_prepare($conn,$sql);
} else {
    $fields = ['setting_id'=>1,'company_name'=>$company_name,'currency'=>$currency,'date_format'=>$date_format,'timezone'=>$timezone];
    if ($optional['items_per_page']) $fields['items_per_page']=$items_per_page;
    if ($optional['enable_notifications']) $fields['enable_notifications']=$enable_notifications;
    if ($optional['maintenance_mode']) $fields['maintenance_mode']=$maintenance_mode;
    if ($optional['company_phone']) $fields['company_phone']=$company_phone;
    if ($optional['company_email']) $fields['company_email']=$company_email;
    if ($optional['company_address']) $fields['company_address']=$company_address;
    if ($optional['tax']) $fields['tax']=$taxValue;
    $cols=implode(', ',array_keys($fields)); $marks=implode(', ',array_fill(0,count($fields),'?')); $types=''; $values=[];
    foreach($fields as $v){ $types .= is_int($v)?'i':(is_float($v)?'d':'s'); $values[]=$v; }
    $stmt=mysqli_prepare($conn,"INSERT INTO settings ($cols) VALUES ($marks)");
}
if (!$stmt) { echo json_encode(['status'=>'error','message'=>'Settings could not be prepared. Please try again.']); exit; }
$stmt->bind_param($types,...$values);
if ($stmt->execute()) echo json_encode(['status'=>'success','message'=>'Settings saved successfully.']);
else echo json_encode(['status'=>'error','message'=>'Settings could not be saved. Please try again.']);
$stmt->close();
