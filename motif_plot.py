import sys
import csv
import matplotlib.pyplot as plt

input_file = sys.argv[1]
output_file = sys.argv[2]

motifs = []
counts = []

with open(input_file, newline='') as f:
    reader = csv.reader(f)
    for row in reader:
        if len(row) >= 2:
            motifs.append(row[0])
            counts.append(int(row[1]))

if not motifs:
    print("No motif data found.")
    sys.exit(1)

plt.figure(figsize=(8, 5))
plt.bar(motifs, counts)
plt.xlabel("Motif")
plt.ylabel("Count")
plt.title("Motif Frequency")
plt.xticks(rotation=45, ha="right")
plt.tight_layout()
plt.savefig(output_file, dpi=200)
plt.close()