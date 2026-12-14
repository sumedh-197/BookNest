"""Offline structural checks; NOT a substitute for PHP/MySQL runtime tests."""
from pathlib import Path
from collections import Counter
import re, subprocess
root=Path(__file__).resolve().parent.parent
schema=(root/'database/database.sql').read_text()
seed=(root/'database/sample_data.sql').read_text()
assert not re.search(r'\bDROP\s+TABLE\b',schema,re.I)
tables={}
for m in re.finditer(r'CREATE TABLE IF NOT EXISTS `(\w+)` \((.*?)\) ENGINE=InnoDB',schema,re.S):
 tables[m[1]]=set(re.findall(r'^\s*`(\w+)`\s+',m[2],re.M))
assert len(tables)==12 and 'daily_fine_rate' in tables['issue_records']
def parse(s):
 rows=[]; row=[]; buf=''; depth=0; quoted=False; i=0
 while i<len(s):
  c=s[i]
  if quoted:
   buf+=c
   if c=="'":
    if i+1<len(s) and s[i+1]=="'":buf+="'";i+=1
    else:quoted=False
  elif c=="'":quoted=True;buf+=c
  elif c=='(':
   if depth:buf+=c
   depth+=1
  elif c==')':
   depth-=1
   if depth:buf+=c
   else:row.append(buf.strip());rows.append(row);row=[];buf=''
  elif c==',' and depth==1:row.append(buf.strip());buf=''
  elif depth:buf+=c
  i+=1
 assert depth==0 and not quoted
 return rows
data={}
for m in re.finditer(r'INSERT INTO `(\w+)` \(([^\n]+)\) VALUES\n(.*?);',seed,re.S):
 t=m[1];cols=[c.strip().strip('`') for c in m[2].split(',')]
 assert set(cols)<=tables[t],(t,set(cols)-tables[t])
 rr=parse(m[3]);assert all(len(r)==len(cols) for r in rr),(t,'invalid tuple arity')
 data[t]=[dict(zip(cols,r)) for r in rr]
assert len(data['books'])==32 and len(data['members'])==8
open_status={"'issued'","'overdue'","'lost'"}
open_loans=[r for r in data['issue_records'] if r['status'] in open_status and r['return_date']=='NULL']
out=Counter(r['book_id'] for r in open_loans)
by_member=Counter(r['member_id'] for r in open_loans)
ready=Counter(r['book_id'] for r in data['reservations'] if r['status']=="'ready'")
for b in data['books']:
 assert int(b['total_copies'])-out[b['id']]==int(b['available_copies']),b['title']
 assert ready[b['id']]<=int(b['available_copies'])
assert max(by_member.values())<=3
issues={r['id']:r for r in data['issue_records']}
payments=Counter()
for r in data['fine_payments']:
 assert r['member_id']==issues[r['issue_record_id']]['member_id']
 payments[r['issue_record_id']]+=round(float(r['amount'])*100)
for r in data['issue_records']:
 assert payments[r['id']]==round(float(r['fine_paid'])*100)
 assert float(r['fine_paid'])<=float(r['fine_amount'])
for r in data['reservations']:
 if r['status']=="'fulfilled'":
  i=issues[r['fulfilled_issue_id']]
  assert i['book_id']==r['book_id'] and i['member_id']==r['member_id']
php=list(root.rglob('*.php'))
# Check literal local hyperlinks included in url()/redirect() calls.
links=0
for p in php:
 for url in re.findall(r"\b(?:url|redirect)\(\s*'([^']+\.php)(?:[^']*)'",p.read_text()):
  assert (root/url).is_file(),(p.relative_to(root),url)
  links+=1
assert not (root/'.env').exists()
assert 'requireCsrf()' in (root/'admin/inquiries.php').read_text()
subprocess.run(['node','--check',str(root/'assets/js/app.js')],check=True)
print(f'PASS: {len(tables)} tables, 32 titles, 8 members, {len(open_loans)} open loans, reconciled reservations & payment ledger, {links} literal PHP route references, JS syntax. ({len(php)} PHP files; PHP lint not performed by this test.)')
