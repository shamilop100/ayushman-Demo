

<?php

if(isset($_REQUEST['img'])){

 


?>

<div class="row">
<img src="<?php echo $_REQUEST['img'] ; ?>" class="img-fluid" alt="Responsive image" width="50%" height="50%">
<h6><?php echo $_REQUEST['img_tag']; ?></h6>
<?php

}
?>
