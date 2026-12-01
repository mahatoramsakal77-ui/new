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

$sql = "SELECT * FROM download_table";
$result = $conn->query($sql);

$conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Downlaod pdf</title>
</head>
<body>

<h1>Download PDF</h1>

<table border="1">
<thead>
  <tr>
    <th>Sr.No</th>
    <th>File Name</th>
    <th>Action</th>
  </tr>
</thead>

<tbody>
  <?php
  $count = 1;
  if($result->num_rows > 0){
    while($row = $result->fetch_assoc()){
      ?>
      <td><?php echo $row['id']; ?></td> 
      <td><?php echo $row['filename']; ?></td> 
      <td><a href="uploads/<?php echo htmlspecialchars($row['filename']); ?>"download>Download</a>

      <a href="uploads/<?php echo htmlspecialchars($row['filename']); ?>" target="_self">View PDF</a> </td>

      <?php
    }
  }else{
    echo "no record founds";
  }

?>
</tbody>


</table>

</body>
</html>