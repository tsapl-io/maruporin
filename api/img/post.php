<?php
$id = md5((string)time() + (string)rand());
move_uploaded_file($_FILES["image"]["tmp_name"], $id);
echo $id;
?>