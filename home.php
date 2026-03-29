<?php
session_start();
require_once 'login.php';
require_once 'db_connect.php';
?>
<!DOCTYPE html>
<html>
<head>
   <title>Protein Sequence Explorer Website</title>
</head>

<body>

<?php include 'menuf.php'; ?>

<h1>Protein Sequence Explorer Website</h1>

<script>
function validate(form) {
   let fail = "";
   
   if(form.max_sequences.value != "" && isNaN(form.max_sequences.value)) {
     fail += "Please enter a Maximum number of sequences.\n";
   }
   
   if (form.min_length.value != "" && isNaN(form.min_length.value)) {
     fail += "Please enter a Minimum sequence length.\n";
   }
   
   if (form.max_length.value != "" && isNaN(form.max_length.value)) {
     fail += "Please enter a Maximum sequence length.\n";
   }
   
   if (form.min_length.value != "" && form.max_length.value !="") {
     if (parseInt(form.min_length.value) > parseInt(form.max_length.value)) {
         fail += "Minimum sequence length cannot be greater than maximum sequence length"
     }
   }
   
   if(form.protein_family.value == "") {
   fail += "Please enter a Protein Name ";
   }
   
   if (form.taxonomic_group.value == "") {
   fail += "Please enter a Taxonomic Group ";
   }
   
   if (fail == "") return true;
   alert(fail);
   return false;
}
</script>

<p>
Please enter a protein family and taxonomic group to return sequences.
</p>

<form action="indexp.php" method="post" onsubmit="return validate(this)">
  
      <p>
          <label for="protein_family">Protein Name:</label><br>
          <input type="text" id="protein_family" name="protein_family" value="glucose-6-phosphatase">
      </p>
      
      <p>
          <label for="taxonomic_group">Taxonomic Group:</label><br>
          <input type="text" id="taxonomic_group" name="taxonomic_group" value="Aves">
      </p>
      
      <p>
          <label>
              <input type="checkbox" name="use_example" value="1">
              Use Example Dataset
          </label>
      </p>
      
      <h2>Advanced Options</h2>
      
      <p>
          <label for="max_sequences">Maximum number of sequences:</label><br>
          <input type="number" id="max_sequences" name="max_sequences" value="50">
      </p>
      
      <p>
          <label for="min_length">Minimum sequence length:</label><br>
          <input type="number" id="min_length" name="min_length">
      </p>
      
      <p>
          <label for="max_length">Maximum sequence length:</label><br>
          <input type="number" id="max_length" name="max_length">
      </p>
      
      <p>
          <input type="submit" value="Run Analysis">
      </p>
      
  </form>
  </body>
  </html>

