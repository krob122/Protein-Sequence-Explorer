import sys
import json
import requests
from Bio import SeqIO

SEARCH_URL = "https://search.rcsb.org/rcsbsearch/v2/query"

def search_pdb(sequence):
    query = {
        "query": {
            "type": "terminal",
            "service": "sequence",
            "parameters": {
                "evalue_cutoff": 1,
                "identity_cutoff": 0.9,
                "target": "pdb_protein_sequence",
                "value": sequence
            }
        },
        "return_type": "entry",
        "request_options": {
            "paginate": {
                "start": 0,
                "rows": 1
            }
        }
    }

    try:
        response = requests.post(SEARCH_URL, json=query, timeout=30)
        response.raise_for_status()
        data = response.json()

        if "result_set" in data and len(data["result_set"]) > 0:
            pdb_id = data["result_set"][0]["identifier"]
            return {
                "match_status": "found",
                "pdb_id": pdb_id,
                "structure_url": f"https://www.rcsb.org/structure/{pdb_id}"
            }
    except Exception:
        pass

    return {
        "match_status": "not_found",
        "pdb_id": None,
        "structure_url": None
    }

def main():
    fasta_file = sys.argv[1]
    results = []

    for record in SeqIO.parse(fasta_file, "fasta"):
        hit = search_pdb(str(record.seq))
        results.append({
            "sequence_accession": record.id,
            "pdb_id": hit["pdb_id"],
            "structure_url": hit["structure_url"],
            "match_status": hit["match_status"]
        })

    print(json.dumps(results))

if __name__ == "__main__":
    main()