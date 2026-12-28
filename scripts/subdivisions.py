# Builds public/data/subdivisions.json from the ISO 3166-2 list of the Debian iso-codes package.
import json, sys, collections, unicodedata
data = json.load(open(sys.argv[1], encoding='utf-8'))['3166-2']
by = collections.defaultdict(list)
for e in data:
    by[e['code'][:2]].append(e)
# where the address uses the second level (provinces), not the regions above it
SECOND = {'ES', 'IT', 'BE', 'PH'}
# where the short code is what people write in an address
CODES = {'BR', 'US', 'CA', 'AU'}
# no usable list: the box stays free text
FREE = {'GB', 'FR', 'SG', 'LU', 'MT'}
# names as people write them in an address
NAMES = {'ES-A': 'Alicante', 'ES-VI': 'Álava', 'ES-CS': 'Castellón', 'ES-V': 'Valencia', 'ES-C': 'A Coruña',
         'BE-BRU': 'Bruxelles / Brussel'}
# listed under the country by ISO, but countries of their own in the country list
SKIP = {'NL-AW', 'NL-CW', 'NL-SX', 'NL-BQ1', 'NL-BQ2', 'NL-BQ3'}
out = {}
for cc, items in sorted(by.items()):
    if cc in FREE:
        continue
    top = [e for e in items if not e.get('parent')]
    if cc in SECOND:
        parents = {e.get('parent', '').split('-')[-1] for e in items if e.get('parent')}
        pick = [e for e in items if e.get('parent')] + [e for e in top if e['code'].split('-')[1] not in parents]
    else:
        pick = top
    rows = []
    for e in pick:
        if e['code'] in SKIP:
            continue
        name = NAMES.get(e['code'], e['name'].split(' [')[0].split(' (see')[0].rstrip('*'))
        if cc == 'IN':
            name = ''.join(c for c in unicodedata.normalize('NFD', name) if not unicodedata.combining(c))
        value = e['code'].split('-')[1] if cc in CODES else name
        rows.append([value, name])
    if len(rows) > 1:
        out[cc] = sorted(rows, key=lambda r: r[1])
json.dump(out, open('public/data/subdivisions.json', 'w', encoding='utf-8'), ensure_ascii=False, separators=(',', ':'))
for cc in ['BR', 'US', 'CA', 'PT', 'ES', 'IT', 'DE', 'CH', 'NL', 'MX', 'AR', 'JP', 'AU', 'BE', 'IN']:
    print(cc, len(out.get(cc, [])), [r[1] for r in out.get(cc, [])][:5])
