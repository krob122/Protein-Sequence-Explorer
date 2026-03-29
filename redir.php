<?php
if(!(isset($_SESSION['protein_family']) &&
     isset($_SESSION['taxonomic_group'])))
  {
  header('location: https://bioinfmsc8.bio.ed.ac.uk/${USER}/complib.php');
  }
?>
