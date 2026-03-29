<?php
require_once 'db_connect.php';
require_once 'login.php';

$row = null;
$message = '';
$motif_summary = [];
$motif_details = [];

if (isset($_GET['analysis_id']) && is_numeric($_GET['analysis_id'])) {
    $analysis_id = (int) $_GET['analysis_id'];

    $stmt = $pdo->prepare('SELECT * FROM analyses WHERE analysis_id = ?');
    $stmt->execute([$analysis_id]);
    $row = $stmt->fetch();

    if ($row) {
        $output_path = __DIR__ . '/outputs/analysis_' . $analysis_id;
        $filtered_fasta = $output_path . '/filtered.fasta';
        $motif_report = $output_path . '/motifs.tbl';

        if (!file_exists($filtered_fasta) || filesize($filtered_fasta) === 0) {
            $message = 'Filtered FASTA file not found or empty.';
        } else {
            $patmatmotifs_cmd = 'patmatmotifs -sequence ' . escapeshellarg($filtered_fasta) .
                                ' -outfile ' . escapeshellarg($motif_report) .
                                ' -rformat2 table 2>&1';

            $patmatmotifs_output = shell_exec($patmatmotifs_cmd);

            if (!file_exists($motif_report) || filesize($motif_report) === 0) {
                $message = 'Motif report was not created.<br><pre>' . htmlspecialchars($patmatmotifs_output) . '</pre>';
            } else {
                $hits = [];
                $current_sequence = null;

                $lines = file($motif_report, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

                foreach ($lines as $line) {
                    $trimmed = trim($line);

                    if (str_starts_with($trimmed, '# Sequence:')) {
                        $after = str_replace('# Sequence:', '', $trimmed);
                        $parts = preg_split('/\s+/', trim($after));
                        $current_sequence = $parts[0] ?? null;
                        continue;
                    }

                    $parts = explode(' ', $trimmed);
                    $parts = array_values(array_filter($parts));

                    if (
                        count($parts) >= 4 &&
                        is_numeric($parts[0]) &&
                        is_numeric($parts[1]) &&
                        is_numeric($parts[2]) &&
                        $current_sequence !== null
                    ) {
                        $start = (int) $parts[0];
                        $end = (int) $parts[1];
                        $score = (int) $parts[2];
                        $motif = $parts[3];

                        $hits[] = [
                            'sequence_accession' => $current_sequence,
                            'motif_name' => $motif,
                            'prosite_accession' => null,
                            'start_position' => $start,
                            'end_position' => $end,
                            'match_summary' => 'Score ' . $score . '; motif ' . $motif
                        ];
                    }
                }

                $delete_stmt = $pdo->prepare('DELETE FROM motif_output WHERE analysis_id = ?');
                $delete_stmt->execute([$analysis_id]);

                if (!empty($hits)) {
                    $insert_stmt = $pdo->prepare('
                        INSERT INTO motif_output
                        (analysis_id, sequence_accession, motif_name, prosite_accession, start_position, end_position, match_summary)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ');

                    foreach ($hits as $hit) {
                        $insert_stmt->execute([
                            $analysis_id,
                            $hit['sequence_accession'],
                            $hit['motif_name'],
                            $hit['prosite_accession'],
                            $hit['start_position'],
                            $hit['end_position'],
                            $hit['match_summary']
                        ]);
                    }

                    $message = count($hits) . ' motif hit(s) inserted successfully.';
                } else {
                    $message = 'Motif scan completed, but no motif hits were found.';
                }
                
                $summary_stmt = $pdo->prepare('
                    SELECT motif_name, COUNT(*) AS hit_count
                    FROM motif_output
                    WHERE analysis_id = ?
                    GROUP BY motif_name
                    ORDER BY hit_count DESC
                ');
                $summary_stmt->execute([$analysis_id]);
                $motif_summary = $summary_stmt->fetchAll();
                
                $plot_file = $output_path . '/motif_plot.png';
$csv_file = $output_path . '/motif_counts.csv';

if (!empty($motif_summary)) {
    $fp = fopen($csv_file, 'w');

    foreach ($motif_summary as $summary_row) {
        fputcsv($fp, [$summary_row['motif_name'], $summary_row['hit_count']]);
    }

    fclose($fp);

    $python = __DIR__ . '/myenv/bin/python';
    $plot_script = __DIR__ . '/motif_plot.py';

    $plot_cmd = escapeshellarg($python) . ' ' .
                escapeshellarg($plot_script) . ' ' .
                escapeshellarg($csv_file) . ' ' .
                escapeshellarg($plot_file) . ' 2>&1';

    $plot_output = shell_exec($plot_cmd);
}
                
                $detail_stmt = $pdo->prepare('
    SELECT sequence_accession, motif_name, prosite_accession, start_position, end_position, match_summary
    FROM motif_output
    WHERE analysis_id = ?
    ORDER BY sequence_accession, start_position
');
$detail_stmt->execute([$analysis_id]);
$motif_details = $detail_stmt->fetchAll();
            }
        }
    } else {
        $message = 'Analysis not found.';
    }
} else {
    $message = 'No valid analysis_id provided.';
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Motif Analysis</title>
</head>
<body>
    <h1>Motif Analysis</h1>

    <?php if ($message): ?>
        <p><?php echo $message; ?></p>
    <?php endif; ?>

    <?php if ($row): ?>
        <p><strong>Analysis ID:</strong> <?php echo htmlspecialchars($analysis_id); ?></p>
    <?php if (!empty($motif_summary)): ?>
        <h2>Motif Summary</h2>
        <table border="1" cellpadding="5">
            <tr>
             <th>Motif</th>
             <th>Count</th>
        </tr>
        <?php foreach ($motif_summary as $summary_row): ?>
            <tr>
                <td><?php echo htmlspecialchars($summary_row['motif_name']); ?></td>
                <td><?php echo htmlspecialchars($summary_row['hit_count']); ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php if (!empty($motif_details)): ?>
    <h2>Detailed Motif Hits</h2>
    <table border="1" cellpadding="5">
        <tr>
            <th>Sequence Accession</th>
            <th>Motif</th>
            <th>Start</th>
            <th>End</th>
            <th>Summary</th>
        </tr>
        <?php foreach ($motif_details as $detail_row): ?>
            <tr>
                <td><?php echo htmlspecialchars($detail_row['sequence_accession']); ?></td>
                <td><?php echo htmlspecialchars($detail_row['motif_name']); ?></td>
                <td><?php echo htmlspecialchars($detail_row['start_position']); ?></td>
                <td><?php echo htmlspecialchars($detail_row['end_position']); ?></td>
                <td><?php echo htmlspecialchars($detail_row['match_summary']); ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
        <p><a href="results.php?analysis_id=<?php echo urlencode($analysis_id); ?>">Back to results</a></p>
    <?php endif; ?>
    
<?php if (isset($plot_file) && file_exists($plot_file)): ?>
    <h2>Motif Frequency Plot</h2>
    <img src="<?php echo 'outputs/analysis_' . urlencode($analysis_id) . '/motif_plot.png'; ?>" alt="Motif Frequency Plot" width="600">
<?php endif; ?>
</body>
</html>