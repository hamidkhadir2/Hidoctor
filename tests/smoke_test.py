#!/usr/bin/env python3
"""
HiDoctor – Smoke-Test (von Hamid Khadir)
Voraussetzung: Datenbank ist installiert (php install.php reinstall)
und MySQL/MariaDB läuft. Startet den PHP-Server selbst auf Port 8011
und prüft Buchung, Doppelbuchung, Absage, Rollen, CSRF und Verwaltung.
Aufruf:  python3 tests/smoke_test.py
"""
import re, subprocess, time, sys, urllib.request, urllib.parse, http.cookiejar

def start(port, root):
    p=subprocess.Popen(['php','-S',f'127.0.0.1:{port}','-t',root+'/public'], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    for _ in range(50):
        try:
            urllib.request.urlopen(f'http://127.0.0.1:{port}/',timeout=2); break
        except Exception: time.sleep(.2)
    return p

class Client:
    def __init__(self, base):
        self.base=base; self.jar=http.cookiejar.CookieJar()
        self.op=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))
    def get(self,path):
        try:
            r=self.op.open(self.base+path,timeout=10); return r.status, r.read().decode('utf-8','replace'), r.geturl()
        except urllib.error.HTTPError as e:
            return e.code, e.read().decode('utf-8','replace'), e.geturl()
    def post(self,path,data):
        req=urllib.request.Request(self.base+path,data=urllib.parse.urlencode(data).encode())
        try:
            r=self.op.open(req,timeout=10); return r.status, r.read().decode('utf-8','replace'), r.geturl()
        except urllib.error.HTTPError as e:
            return e.code, e.read().decode('utf-8','replace'), e.geturl()
    def csrf(self,html):
        m=re.search(r'name="csrf_token" value="([a-f0-9]+)"',html); assert m,'no csrf'; return m.group(1)
    def login(self,email,pw='HiDoctor2026!'):
        s,h,u=self.get('/login.php'); t=self.csrf(h)
        return self.post('/login.php',{'csrf_token':t,'email':email,'passwort':pw})

fails=[]
def check(name,cond,extra=''):
    print(('PASS' if cond else 'FAIL'),name,extra)
    if not cond: fails.append(name)

import os
wurzel=os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
hd=start(8011,wurzel)
try:
    c=Client('http://127.0.0.1:8011')
    s,h,u=c.get('/'); check('index 200',s==200)
    check('hero text','Arzttermin online buchen' in h)
    check('doctor image','arzt-hero.svg' in h and 'arzt-1.svg' in h)
    check('author','Hamid Khadir' in h)
    s,h,u=c.get('/?fachgebiet=2'); check('filter dental','Emre Yilmaz' in h and 'Anna Berger' not in h.split('id="aerzte"')[1])
    s,h,u=c.get('/arzt.php?id=1'); check('arzt page slots','Freie Termine bei' in h and 'zeit-knopf' in h)
    m=re.search(r'buchung\.php\?arzt=1&amp;datum=([\d-]+)&amp;zeit=([\d:]+)',h)
    check('slot link found',bool(m)); datum,zeit=m.groups(); print(' slot',datum,zeit)
    # guest booking redirects to login
    s,h,u=c.get(f'/buchung.php?arzt=1&datum={datum}&zeit={zeit}')
    check('guest -> login','login.php' in u)
    # login as patient (should return to booking)
    s,h,u=c.login('sabine.klein@hidoctor.example')
    check('patient login -> booking','buchung.php' in u,u)
    t=c.csrf(h)
    s,h,u=c.post('/buchung.php',{'csrf_token':t,'arzt':1,'datum':datum,'zeit':zeit,'leistung':2,'versicherung':'gesetzlich','notiz':'Testbuchung'})
    check('booking success','buchung_erfolg.php' in u and 'HD-' in h,u)
    code=re.search(r'HD-[A-Z0-9]{6}',h).group(0); print(' code',code)
    # double booking same slot by another patient
    c2=Client('http://127.0.0.1:8011'); c2.login('max.mustermann@hidoctor.example')
    s,h,u=c2.get(f'/buchung.php?arzt=1&datum={datum}&zeit={zeit}'); t=c2.csrf(h)
    s,h,u=c2.post('/buchung.php',{'csrf_token':t,'arzt':1,'datum':datum,'zeit':zeit,'leistung':2,'versicherung':'privat','notiz':''})
    check('double booking blocked','vergeben' in h or 'gebucht' in h)
    # meine termine + cancel
    s,h,u=c.get('/meine_termine.php'); check('meine termine shows code',code in h)
    # find termin id near code: forms order; get all ids
    ids=re.findall(r'name="termin_id" value="(\d+)"',h); t=c.csrf(h)
    # cancel the newest (first kommende is demo? order desc date; our booking maybe first) - cancel each? just cancel first and check slot freed via db later
    s,h,u=c.post('/meine_termine.php',{'csrf_token':t,'termin_id':ids[0]})
    check('cancel works','abgesagt' in h)
    # role guard: patient cannot admin
    s,h,u=c.get('/admin.php'); check('patient blocked admin',s==403,str(s))
    # CSRF missing
    s,h,u=c.post('/meine_termine.php',{'termin_id':1}); check('csrf blocked',s==403,str(s))
    # doctor login + confirm flow: book again as patient first
    s,h,u=c.get('/arzt.php?id=1'); m=re.search(r'buchung\.php\?arzt=1&amp;datum=([\d-]+)&amp;zeit=([\d:]+)',h); datum2,zeit2=m.groups()
    s,h,u=c.get(f'/buchung.php?arzt=1&datum={datum2}&zeit={zeit2}'); t=c.csrf(h)
    s,h,u=c.post('/buchung.php',{'csrf_token':t,'arzt':1,'datum':datum2,'zeit':zeit2,'leistung':1,'versicherung':'gesetzlich','notiz':'Arzt-Test'})
    check('second booking', 'buchung_erfolg' in u)
    d=Client('http://127.0.0.1:8011'); s,h,u=d.login('anna.berger@hidoctor.example')
    check('doctor login dashboard','Sprechstunde' in h)
    s,h,u=d.get(f'/arzt_termine.php?datum={datum2}')
    check('doctor sees patient','Sabine Klein' in h)
    tid=re.search(r'name="termin_id" value="(\d+)"',h).group(1); t=d.csrf(h)
    s,h,u=d.post('/arzt_termine.php',{'csrf_token':t,'termin_id':tid,'datum':datum2,'aktion':'bestaetigen'})
    check('doctor confirms','Bestätigt' in h)
    # admin
    a=Client('http://127.0.0.1:8011'); s,h,u=a.login('verwaltung@hidoctor.example')
    s,h,u=a.get('/admin.php'); check('admin page','Praxisverwaltung' in h and 'Anna Berger' in h)
    t=a.csrf(h)
    s,h,u=a.post('/admin.php',{'csrf_token':t,'aktion':'fachgebiet_anlegen','fach_name':'Augenheilkunde','fach_beschreibung':'Sehtest'})
    check('admin add specialty','Augenheilkunde' in h)
    # register new patient
    r=Client('http://127.0.0.1:8011'); s,h,u=r.get('/registrieren.php'); t=r.csrf(h)
    s,h,u=r.post('/registrieren.php',{'csrf_token':t,'name':'Test Patientin','email':'test.patientin@example.de','phone':'','birth_date':'1990-01-01','versicherung':'gesetzlich','passwort':'SicherPasswort2026','passwort2':'SicherPasswort2026'})
    check('register works','index.php' in u,u)
    # wrong password
    w=Client('http://127.0.0.1:8011'); s,h,u=w.login('sabine.klein@hidoctor.example','falsch')
    check('wrong password rejected','falsch' in h)
    # legal pages
    for p in ['/impressum.php','/datenschutz.php','/404.php']:
        s,h,u=c.get(p); check(p,s in (200,404),str(s))
finally:
    hd.terminate()
print('FAILS:',fails)
sys.exit(1 if fails else 0)
