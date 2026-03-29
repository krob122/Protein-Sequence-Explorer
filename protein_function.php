function fetch_ncbi_protein_fasta(string $protein_family, string $taxonomic_group, string $output_file): bool
{
    $query = sprintf(
        '%s[Protein Name] AND %s[Organism]',
        $protein_family,
        $taxonomic_group
    );

    $command =
        'esearch -db protein -query ' . escapeshellarg($query) .
        ' | efetch -format fasta > ' . escapeshellarg($output_file) . ' 2>/dev/null';

    shell_exec($command);

    return file_exists($output_file) && filesize($output_file) > 0;
}

