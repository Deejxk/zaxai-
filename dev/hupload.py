#!/usr/bin/env python3
"""Upload local files to the zaxmultispace.cloud public_html via the Hostinger TUS file API.
Usage: hupload.py <local_root> <remote_prefix> <relative paths...>
Each file local_root/rel is written to public_html/remote_prefix/rel (overwriting)."""
import json, os, subprocess, sys, urllib.parse
API = 'https://developers.hostinger.com/api/hosting/v1/files/upload-urls'
def sh(args, data=None):
    r = subprocess.run(args, input=data, capture_output=True)
    return r.stdout.decode(errors='replace')
creds = json.loads(sh(['curl', '-s', '-X', 'POST', API, '-H', 'Authorization: Bearer x', '-H', 'Content-Type: application/json',
                       '-d', json.dumps({'username': 'u547622697', 'domain': 'zaxmultispace.cloud'})]))
url, a, b = creds['url'].rstrip('/'), creds['auth_key'], creds['rest_auth_key']
root, prefix, files = sys.argv[1], sys.argv[2].strip('/'), sys.argv[3:]
ok = True
for rel in files:
    local = os.path.join(root, rel)
    size = os.path.getsize(local)
    dest = url + '/' + urllib.parse.quote(f'{prefix}/{rel}' if prefix else rel) + '?override=true'
    H = ['-H', f'X-Auth: {a}', '-H', f'X-Auth-Rest: {b}', '-H', 'Tus-Resumable: 1.0.0']
    c = sh(['curl', '-s', '-o', '/dev/null', '-w', '%{http_code}', '-X', 'POST', dest, *H, '-H', f'Upload-Length: {size}', '-H', 'Upload-Offset: 0'])
    if size:
        p = sh(['curl', '-s', '-o', '/dev/null', '-w', '%{http_code}', '-X', 'PATCH', dest, *H, '-H', 'Content-Type: application/offset+octet-stream', '-H', 'Upload-Offset: 0', '--data-binary', '@' + local])
    else:
        p = '-'
    good = c == '201' and p in ('204', '-')
    ok &= good
    print(('OK  ' if good else 'ERR ') + f'{rel} ({size}B) create={c} patch={p}')
sys.exit(0 if ok else 1)
