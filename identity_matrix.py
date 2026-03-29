import os
os.environ["MPLCONFIGDIR"] = "/localdisk/home/s2223599/public_html/Website/mplconfig"
from Bio import AlignIO
import numpy as np
import matplotlib.pyplot as plt
import sys
import pandas as pd


# Inputs
alignment_file = sys.argv[1]
matrix_file = sys.argv[2]
heatmap_file = sys.argv[3]

# Load alignment file
alignment = AlignIO.read(alignment_file, "fasta")

names = [record.id for record in alignment]
seqs = [str(record.seq) for record in alignment]

n = len(seqs)

# Percent identity
def percent_identity(seq1, seq2):
    matches = 0
    compared = 0

    for a, b in zip(seq1, seq2):
        if a != '-' and b != '-':
            compared += 1
            if a == b:
                matches += 1

    return (matches / compared) * 100 if compared > 0 else 0.0

# Create matrix
matrix = np.zeros((n, n))

for i in range(n):
    for j in range(n):
        matrix[i][j] = percent_identity(seqs[i], seqs[j])

# Save matrix
with open(matrix_file, "w") as f:
    f.write("\t" + "\t".join(names) + "\n")
    for i, row in enumerate(matrix):
        f.write(names[i] + "\t" + "\t".join(map(str, row)) + "\n")
# Create table        
def tsv2html(tsv_file_name, html_file_name):
    df = pd.read_csv(tsv_file_name, sep='\t', header=0)

    
    old_width = pd.get_option('display.max_colwidth')
    pd.set_option('display.max_colwidth', None)

    with open(html_file_name, 'w') as html_file:
        html_file.write(df.to_html(index=True))  

    pd.set_option('display.max_colwidth', old_width)

html_file = matrix_file.replace('.tsv', '.html')

tsv2html(matrix_file, html_file)       

# Heatmap
fig, ax = plt.subplots(figsize=(12,10))

im = ax.imshow(matrix)

# Axes labels
ax.set_xticks(range(len(names)))
ax.set_xticklabels(names, rotation=90, fontsize=6)

ax.set_yticks(range(len(names)))
ax.set_yticklabels(names, fontsize=6)

fig.colorbar(im)

# Save
fig.tight_layout()
fig.savefig(heatmap_file, dpi=300)
plt.close(fig)