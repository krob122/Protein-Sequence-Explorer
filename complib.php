<?php
session_start();
require_once 'login.php';
require_once 'db_connect.php';
echo <<<HTML
?>

<html>
<head>
   <title>Website<title>
<head>

<?php include 'menuf.php'; ?>

<h1>Protein Sequence Explorer Tool</h1>

<script>
   function validate(form) {
   fail = ""
   if(form.protein_family.value =="") fail = "Must Give Protein Name "
   if(form.taxonomic_group.value == "") fail += "Must Give Taxonomic Group"
   if(fail =="") return true
       else {alert(fail); return false}
   }
</script>

<p>
Enter a protein family and taxonomic group to retrieve sequences.
</p>

<form action="indexp.php" method="post" onSubmit="return validate(this)">
  <pre>
       Protein Name<input type="text" name="protein_family" value="glucose-6-phosphatase"/>   ///can remove value part
       Taxonomic Group <input type="text" name="taxonomic_group" value="Aves"/>
       Use Example Dataset <input type="checkbox" name="use_example" value="1" />
       
                   <input type="submit" value="Run" />
</pre></form>

</body>
</html>

