"""Opens every link each demo role can reach, and prints errors and slow pages. Usage: python scripts/crawl.py [address] [pages per role]"""
import http.cookiejar, re, sys, time, urllib.error, urllib.parse, urllib.request
from collections import deque

BASE = sys.argv[1] if len(sys.argv) > 1 else 'http://localhost:4800'
LIMIT = int(sys.argv[2]) if len(sys.argv) > 2 else 25
slow, bad, total = [], [], 0

for role in ['director', 'registrar', 'program_head', 'accountant', 'teacher', 'student', 'guardian']:
    web = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    page = web.open(BASE + '/login').read().decode()
    token = re.search(r'name="_token" value="([^"]+)"', page).group(1)
    action = next(a for a in re.findall(r'action="([^"]+)"', page) if a.rstrip('/').endswith('/' + role))
    queue, seen, shapes = deque(['/espace']), set(), {}
    web.open(urllib.parse.urljoin(BASE, action), urllib.parse.urlencode({'_token': token}).encode())
    while queue and len(seen) < LIMIT:
        path = queue.popleft()
        shape = re.sub(r'\d+', 'N', path.split('?')[0])
        if path in seen or shapes.get(shape, 0) >= 1:
            continue
        seen.add(path); shapes[shape] = 1; start = time.time()
        try:
            answer = web.open(BASE + path, timeout=60); code, body, kind = answer.status, answer.read(), answer.headers['Content-Type']
        except urllib.error.HTTPError as error:
            code, body, kind = error.code, error.read(), ''
        spent = time.time() - start; total += 1
        if code != 200: bad.append((role, code, path))
        slow.append((round(spent, 2), len(body) // 1024, role, path))
        if 'html' in (kind or ''):
            for link in re.findall(r'href="([^"#]+)"', body.decode()):
                link = link.replace('&amp;', '&').replace(BASE, '')
                if link.startswith('/espace'): queue.append(link)
print(total, 'pages')
print('errors:', *bad, sep='\n  ')
print('slowest (s, KB):', *sorted(slow, reverse=True)[:12], sep='\n  ')
