<?php
session_start();
require_once 'db_connect.php';
if(isset($_POST['protein_family']) &&
   isset($_POST['taxonomic_group'])) {
   $_SESSION['protein_family'] = trim($_POST['protein_family']);
   $_SESSION['taxonomic_group'] = trim($_POST['taxonomic_group']);
   $_SESSION['use_example'] = isset($_POST['use_example']) ? 1 : 0;
   
   $_SESSION['max_sequences'] = isset($_POST['max_sequences']) ? trim($_POST['max_sequences']) : '';
   $_SESSION['min_length'] = isset($_POST['min_length']) ? trim($_POST['min_length']) : '';
   $_SESSION['max_length'] = isset($_POST['max_length']) ? trim($_POST['max_length']) : '';
   
   $protein_family = $_SESSION['protein_family'];
   $taxonomic_group = $_SESSION['taxonomic_group'];
   $use_example = $_SESSION['use_example'];
   $max_sequences = $_SESSION['max_sequences'];
   $min_length = $_SESSION['min_length'];
   $max_length = $_SESSION['max_length'];
   
   
   if (empty($protein_family)) {
        $errormsg = 'Protein family is required.';
   } elseif (empty($taxonomic_group)) {
       $errormsg = 'Taxonomic group is required.';
   } elseif (!empty($max_sequences) && (!is_numeric($max_sequences) or (int)$max_sequences <= 0)) {
       $errormsg = 'Maximum number of sequences must be a positive number'
   } elseif (!empty($min_length) && (!is_numeric($min_length) or (int)$min_length <= 0)) {
        $errormsg = "Minimum sequence length must be a positive number.";
   } elseif (!empty($max_length) && (!is_numeric($max_length) or (int)$max_length <= 0)) {
        $errormsg = "Maximum sequence length must be a positive number.";
   } elseif (!empty($min_length) && !empty($max_length) && (int)$min_length > (int)$max_length) {
        $errormsg = "Minimum sequence length cannot be greater than maximum sequence length.";
   }  
       
} else {
    header('Location: complib.php');
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Analysis Request Complete</title>
</head>
<body>

<?php include 'menuf.php'; ?>

<h1>Analysis Request Complete</h1>

<?php if ($error !== ""): ?>
    <p><?php echo htmlspecialchars($error); ?></p>
    <p><a href="complib.php">Back<\a></p>

<?php else: ?>

<p><strong>Protein family:</strong> <?php echo htmlspecialchars($protein_family); ?></p>
<p><strong>Taxonomic group:</strong> <?php echo htmlspecialchars($taxonomic_group); ?></p>
<p><strong>Use example dataset?</strong> <?php echo $use_example ? 'Yes' : 'No'; ?></p>
<p><strong>Maximum number of sequences:</strong>
        <?php echo $max_sequences !== '' ? htmlspecialchars($max_sequences) : 'Not set'; ?>
    </p>
    <p><strong>Minimum sequence length:</strong>
        <?php echo $min_length !== '' ? htmlspecialchars($min_length) : 'Not set'; ?>
    </p>
    <p><strong>Maximum sequence length:</strong>
        <?php echo $max_length !== '' ? htmlspecialchars($max_length) : 'Not set'; ?>
    </p>
<?php endif; ?>

</body>
</html>


/// only the last error  found will be shown so they overwrite one another - use elseif?///