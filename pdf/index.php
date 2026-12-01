<?php
$servername = "localhost";
$username = "root";
$database = "back_end";
$password = '';
$port = 3307;

$conn = new mysqli($servername,$username,$password,$database,$port);
if($conn->connect_error){
  die("connection failled: ".$conn->connect_error);
}

if(isset($_POST['submit'])){
  $targetDir = "uploads/";
  $targetFile = $targetDir.basename($_FILES["pdfFile"]["name"]);
  $fileType = strtolower(pathinfo($targetFile,PATHINFO_EXTENSION));

  if($fileType != "pdf" || $_FILES["pdfFile"]["size"] > 5000000){
    echo "Error: only pdf files less then 2MB are allowed to upload";
  }else{
    if(move_uploaded_file($_FILES["pdfFile"]["tmp_name"],$targetFile)){
      $filename = $_FILES["pdfFile"]["name"];
      $folder_path = $targetDir;
      $time_stamp = date('Y-m-d H:i:s');

      $sql = "INSERT INTO download_table(filename,folder_path,time_stamp)VALUES('$filename','$folder_path','$time_stamp')";

        if($conn->query($sql) === TRUE){
          echo "File uploaded Successfully";
        }else{
          echo "Error : ".$sql. "<br>".$conn->error;
        }
    }else{
        echo "Error uploading file";
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>
</head>
<body>

<form action="" method="post" enctype="multipart/form-data">

<div class="form-group">
  <label for="pdfFile">Select PDF File : </label>
  <input type="file" name="pdfFile" id="pdfFile">
</div>

<button type="submit" name="submit">Upload File</button>
<button type="reset">Reset</button>
</form>

</body>
</html>