"""Generate precos.json, dados.json and servicos.json from _data/"""
import os, json, yaml, glob

PROJECT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
PROG_DIR = os.path.join(PROJECT, '_data', 'programas')
SERV_DIR = os.path.join(PROJECT, '_data', 'servicos')

# Programs
programas = []
precos = {}
for fpath in sorted(glob.glob(os.path.join(PROG_DIR, '*.yml'))):
    with open(fpath, 'r', encoding='utf-8') as f:
        p = yaml.safe_load(f)
    if p and 'id' in p:
        programas.append(p)
        precos[p['id']] = {
            'nome': p.get('nome', ''),
            'preco_exibe': p.get('preco_exibe', ''),
            'planos': p.get('planos', []),
            'bulk_discount': p.get('bulk_discount', {})
        }

with open(os.path.join(PROJECT, 'precos.json'), 'w', encoding='utf-8') as f:
    json.dump(precos, f, ensure_ascii=False, indent=2)

# Services
servicos = []
for fpath in sorted(glob.glob(os.path.join(SERV_DIR, '*.yml'))):
    with open(fpath, 'r', encoding='utf-8') as f:
        s = yaml.safe_load(f)
    if s and 'id' in s:
        servicos.append(s)

# Combine into dados.json
dados = {'programas': programas, 'servicos': servicos}
with open(os.path.join(PROJECT, 'dados.json'), 'w', encoding='utf-8') as f:
    json.dump(dados, f, ensure_ascii=False, indent=2)

print(f"Generated: {len(programas)} programs, {len(servicos)} services")