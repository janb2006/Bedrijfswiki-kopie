# Cookbook – Productieomgeving op ai-pc

Dit cookbook laat zien hoe ik de productieomgeving van BedrijfsWiki heb opgebouwd: van een lege server tot twee werkende klantomgevingen (Addit en Nedinsco) met een eigen AI-dienst. Per stap staat wat ik deed, waarom, en welk bewijs erbij hoort. De volledige uitleg per stap staat in het installatiehandboek (versie 2, 1 december 2026); de stapnummers tussen haakjes verwijzen daarnaar.

In dit document staan geen wachtwoorden, sleutels of tokens. Die staan in KeePassXC.

## Inhoud

1. [Basisgegevens](#1-basisgegevens)
2. [Introductie](#2-introductie)
3. [Requirements](#3-requirements)
4. [Stappenplan](#4-stappenplan)
5. [Analyse en bevindingen](#5-analyse-en-bevindingen)
6. [Problemen en troubleshooting](#6-problemen-en-troubleshooting)
7. [Resultaten](#7-resultaten)
8. [Securityadvies](#8-securityadvies)
9. [Conclusie en reflectie](#9-conclusie-en-reflectie)
10. [Bijlagen](#10-bijlagen)

## Mappenstructuur

```
BedrijfsWiki/
├── README.md
└── CookBook/
    ├── README.md
    ├── INFO
    ├── pentest-jetson/                       (eigen cookbook, zelfde opbouw)
    └── productie/
        ├── README.md                         uitleg van deze map
        ├── Cookbook.md                       dit document
        ├── screenshots/                      01-switches-vlan60.png tot en met 41-fortigate-wazuh-dienst.png
        ├── configs/
        │   ├── BedrijfsWiki-installatie/     compose-bestanden, Caddyfile, voorbeeldinstellingen, beheerscripts
        │   └── switches/                     sw01-vlan60.txt, sw02-vlan60.txt
        ├── scripts/                          koppel-sleutels.sh, herstel-backend-env-nedinsco.sh, scheidingstest-klanten.sh
        └── results/                          controleer-sleutels, tabellen, controle en Test-NetConnection
```

---

## 1. Basisgegevens

| Gegeven | Waarde |
|---|---|
| Titel project | Bedrijfswiki met AI-chatbot – productieomgeving op ai-pc |
| Naam student | Yehor Kasimov (fase 2 en stap 1.8 door Jan Brouwers) |
| Opleiding | [invullen: naam en niveau] |
| Kerntaak / werkproces | [invullen, bijvoorbeeld P2-K2-W1] |
| Type lab | Linux en DevOps: een fysieke Ubuntu-server met Docker in een eigen VLAN (VLAN 60) achter de FortiGate, plus Cisco-switches; productie |
| Datum | 19 november 2026 tot en met 3 december 2026 |
| Versie | 0.2 (concept) |

## 2. Introductie

Dit cookbook beschrijft alle stappen die ik heb uitgevoerd om de productieomgeving van BedrijfsWiki op ai-pc op te bouwen. Ik heb het zo geschreven dat een medestudent de omgeving met dit document, de bestanden in [configs/](configs/) en [scripts/](scripts/) en de wachtwoordkluis opnieuw kan opbouwen.

**Wat ga ik doen?**
Ik bouw een nieuwe AI-server (ai-pc) op voor BedrijfsWiki: netwerk, Ubuntu met versleutelde schijven, de GPU-driver, Docker, een eigen AI-dienst (vLLM) en per klant een eigen omgeving met website, backend, PostgreSQL en Qdrant, achter één HTTPS-proxy (Caddy).

**Wat is de context?**
BedrijfsWiki is een wiki met AI-chatbot voor twee klanten: Addit en Nedinsco. De oude opzet (Ollama, MySQL) is vervangen. We begonnen schoon: er zijn geen gegevens overgezet. De wiki is alleen intern bereikbaar, onder namen als `addit.wiki.internal`, met een eigen CA.

**Wat is het doel?**
Een veilige en stabiele productieomgeving waarin:
- Addit en Nedinsco strikt gescheiden zijn (eigen database, zoekindex, sleutels en netwerken);
- alleen de AI-dienst gedeeld wordt, zonder internet en met een API-sleutel;
- van buiten alleen HTTPS (poort 443) bereikbaar is;
- alles gedocumenteerd is, zonder geheimen.

**Eisen, ontwerp en tests**
De eisen van de klant staan in de [FIB](../FIB.md). Waarom de omgeving zo is opgebouwd, staat in het [technisch ontwerp](../TechnischOntwerp.md). Alle tests met resultaat en screenshot staan in het [testrapport](../Testrapport.md).

**Netwerkschema**

```
                 Internet
                    |
                  wan1
          +-------------------+
          | FortiGate 60F     |   ai-server.60 = 172.16.60.1 (VLAN 60 op internal1)
          | Forti01           |
          +-------------------+
                internal1
                    |  trunk
          SW01 Gi1/0/33   core-switch
          SW01 Gi1/0/13
                    |  trunk (native VLAN 99)
          SW02 Gi1/0/1    bureau-switch
          SW02 Gi1/0/25   access-poort, VLAN 60
                    |
  +-------------------------------------------------------------------+
  | ai-pc 172.16.60.10                                                |
  |                                                                   |
  |  caddy  172.16.60.10:443 (HTTPS met een eigen CA)                 |
  |    |                         |                                    |
  |  addit-proxy             nedinsco-proxy                           |
  |    |                         |                                    |
  |  addit-web               nedinsco-web                             |
  |    |  addit-intern           |  nedinsco-intern (internal)        |
  |  addit-backend           nedinsco-backend                         |
  |  addit-postgres          nedinsco-postgres                        |
  |  addit-qdrant            nedinsco-qdrant                          |
  |    |  ai-addit               |  ai-nedinsco (internal)            |
  |    +-------- vllm-chat en vllm-embed (GPU) --------+              |
  |                                                                   |
  |  portainer  127.0.0.1:9443 (alleen via een SSH-tunnel)            |
  +-------------------------------------------------------------------+

  Andere VLAN's achter de FortiGate:
  VLAN 10 (mgmt)   beheer-pc 172.16.10.50, DNS-server 172.16.10.10
  VLAN 20          monitoring01 172.16.20.16 (Wazuh)
  VLAN 30 (users)  kantoor-pc's: alleen HTTPS naar ai-pc
```

Op het netwerk addit-intern zitten web, backend, postgres en qdrant van Addit; alleen de backend zit ook op ai-addit. Bij Nedinsco is het net zo. De netwerken ai-addit, ai-nedinsco en de intern-netwerken hebben geen internet (`internal: true` in de compose-bestanden).

## 3. Requirements

**Tools**
- PuTTY en WinSCP (SSH en bestanden naar de server)
- KeePassXC (wachtwoorden en sleutels)
- Rufus (installatiestick)
- Webinterface van de FortiGate
- Cisco IOS-commandoregel van de switches
- Op de server: Docker Compose, nano, openssl, psql
- Claude Code (bij het schrijven van de nieuwe backend en het ombouwen van de website)

**Accounts**
- Persoonlijke accounts `yehor` en `jan` op de server, alleen met een SSH-sleutel
- Beheeraccount op de FortiGate en `enable` op de switches
- Een persoonlijk beheeraccount in Portainer
- De eerste beheerder in de wiki van Addit en van Nedinsco, met 2FA

**Systemen**
- ai-pc (172.16.60.10, VLAN 60)
- Beheer-pc (172.16.10.50, VLAN 10)
- FortiGate 60F (Forti01), gateway 172.16.60.1 op interface ai-server.60
- Bureau-switch SW02 en core-switch SW01
- Interne DNS-server 172.16.10.10

| Onderdeel | Versie of status |
|---|---|
| Processor | AMD Ryzen 9 9950X3D |
| Geheugen | 64 GB DDR5 |
| Videokaart | NVIDIA RTX PRO 4500 Blackwell, 32 GB |
| Opslag | 2× WD Black SN8100 (NVMe), RAID 1 |
| Moederbord | Gigabyte X870 AORUS ELITE WIFI7 |
| Netwerkkaart | Realtek RTL8125D |
| Besturingssysteem | Ubuntu Server 26.04 LTS |
| NVIDIA-driver | 595.99.02, CUDA 13.2 (zie [22-nvidia-smi](screenshots/22-nvidia-smi.png)) |
| Docker Engine en Compose | [invullen] |
| NVIDIA Container Toolkit | [invullen] |
| vLLM | v0.34.0 |
| Chatmodel | Mistral Small 3.2 24B Instruct 2506, NVFP4 (RedHatAI), servernaam `mistral-small` |
| Embeddingmodel | BGE-M3, 1024 dimensies, servernaam `bge-m3` |
| Caddy | 2.11.9 |
| PostgreSQL | 18.7 |
| Qdrant | v1.20.2 |
| Portainer CE | 2.45.4 (zie [26-vllm-ps](screenshots/26-vllm-ps.png)) |
| Images backend en website | 2026.12.1 |
| Backend | Python 3.13, FastAPI |
| Website | PHP 8.4 met Apache |
| Firmware FortiGate | [invullen] |
| IOS-versie SW01 en SW02 | [invullen] |
| KeePassXC, PuTTY, WinSCP | [invullen] |

---

## 4. Stappenplan

### Stap 1 – Configureer de wachtwoordkluis (0.1)

**Actie:** Ik maak in KeePassXC de database BedrijfsWiki-beheer aan, met een wachtzin en een sleutelbestand. Ik maak de groepen BIOS, Server, Databases, API-sleutels, Accounts, Addit en Nedinsco.
**Tool:** KeePassXC
**Command:** Niet van toepassing: ik heb dit in KeePassXC zelf gedaan.
**Screenshot:** Niet van toepassing: een schermafbeelding van de kluis laat zien welke geheimen er zijn.
**Waarom?** Alle wachtwoorden en sleutels van de server staan op één versleutelde plek, die alleen opengaat met de wachtzin én het sleutelbestand. Zo staan ze nooit in documenten, Git of de chat.

### Stap 2 – Configureer VLAN 60 op de switches (0.2)

**Actie:** Ik maak VLAN 60 (AI-SERVER) aan op SW02 en SW01, zet de poort van de server (Gi1/0/25) in VLAN 60 en geef VLAN 60 door over de trunks naar de core-switch en de FortiGate. Beide switches zet ik op `vtp mode transparent`.
**Tool:** PuTTY, Cisco IOS
**Command:**

Op SW02 (deel van de configuratie):

```
enable
configure terminal
vtp mode transparent
vlan 60
 name AI-SERVER
 exit
interface GigabitEthernet1/0/1
 description Trunk naar core-switch SW01 Gi1/0/13
 switchport mode trunk
 switchport trunk native vlan 99
 switchport trunk allowed vlan 10,20,30,40,50,60,99
 switchport nonegotiate
 no shutdown
interface GigabitEthernet1/0/25
 description AI-server BedrijfsWiki
 switchport mode access
 switchport access vlan 60
 switchport nonegotiate
 spanning-tree portfast
 spanning-tree bpduguard enable
 no shutdown
 end
```

Op SW01 (deel van de configuratie):

```
configure terminal
vtp mode transparent
vlan 60
 name AI-SERVER
 exit
interface GigabitEthernet1/0/13
 description Trunk naar bureau-switch Gi1/0/1
 switchport mode trunk
 switchport trunk native vlan 99
 switchport trunk allowed vlan 10,20,30,40,50,60,99
 switchport nonegotiate
 no shutdown
interface GigabitEthernet1/0/33
 description Trunk naar FortiGate
 switchport trunk allowed vlan add 60
 end
```

Op beide switches:

```
write memory
show vtp status
show vlan brief
show interfaces trunk
```

De volledige configuratie, met alle VLAN's en poorten, staat in [configs/switches/sw02-vlan60.txt](configs/switches/sw02-vlan60.txt) en [configs/switches/sw01-vlan60.txt](configs/switches/sw01-vlan60.txt). Ik plak die in PuTTY na `enable`.

**Screenshot:**
![VLAN 60 op de switches](screenshots/01-switches-vlan60.png) [screenshot maken]

**Waarom?** De server krijgt een eigen VLAN. Zo gaat al het verkeer van en naar de server via de FortiGate, en bepaal ik daar wat mag. `vtp mode transparent` voorkomt dat de ene switch de VLAN-lijst van de andere overschrijft. De native VLAN 99 is een "blackhole": er zit niets op.

### Stap 3 – Configureer de interface ai-server.60 op de FortiGate (0.3)

**Actie:** Ik maak in Network - Interfaces - Create New - Interface de VLAN-interface voor de server aan.
**Tool:** Webinterface van de FortiGate
**Command:** Niet van toepassing: ik heb dit in de webinterface ingesteld, met deze waarden.

| Veld | Waarde |
|---|---|
| Name | ai-server.60 |
| Type | VLAN |
| Interface | internal1 |
| VLAN ID | 60 |
| Role | LAN |
| IP/Netmask | 172.16.60.1/255.255.255.0 |
| Administrative Access | alleen PING |
| DHCP Server | uit |

**Screenshot:**
![Menu Interfaces](screenshots/02-fortigate-interfaces-menu.png)
![Interface ai-server.60](screenshots/03-fortigate-ai-server60.png)

**Waarom?** De FortiGate wordt de gateway van VLAN 60. Beheer van de FortiGate staat op deze interface uit, zodat de server de FortiGate niet kan beheren. DHCP staat uit, want de server krijgt een vast adres.

### Stap 4 – Configureer het adresobject en de diensten op de FortiGate (0.3)

**Actie:** Ik maak het adresobject `ai-server` (172.16.60.10/32) en twee diensten: SMTP-587 (TCP 587) en Tailscale (UDP 41641).
**Tool:** Webinterface van de FortiGate
**Command:** Niet van toepassing: ik heb dit in Policy & Objects - Addresses en Policy & Objects - Services ingesteld.
**Screenshot:**
![Adres ai-server](screenshots/04-fortigate-adres-ai-server.png)
![Dienst SMTP-587](screenshots/05-fortigate-dienst-smtp587.png)
![Dienst Tailscale](screenshots/06-fortigate-dienst-tailscale.png)

**Waarom?** Met een object van één adres (/32) gelden de policies alleen voor de server. De diensten heb ik nodig voor mail (587) en voor Tailscale (41641).

### Stap 5 – Configureer de firewallpolicies op de FortiGate (0.3)

**Actie:** Ik maak de policies voor de server aan. De laatste twee kwamen later.
**Tool:** Webinterface van de FortiGate
**Command:** Niet van toepassing: ik heb dit in Policy & Objects - Firewall Policy ingesteld.

| Datum | Name | Van – Naar | Source – Destination | Service | Action | NAT |
|---|---|---|---|---|---|---|
| 19-11 | users-ai-HTTPS-ALLOW | users.30 – ai-server.60 | all – ai-server | HTTPS | ACCEPT | uit |
| 19-11 | mgmt-ai-SSH-ALLOW | mgmt.10 – ai-server.60 | all – ai-server | SSH | ACCEPT | uit |
| 19-11 | ai-wan-ALLOW | ai-server.60 – wan1 | ai-server – all | HTTP, HTTPS, DNS, NTP, Tailscale, SMTP-587 | ACCEPT | aan |
| 19-11 | ai-mgmt-DNS-ALLOW | ai-server.60 – mgmt.10 | ai-server – [invullen] | DNS | ACCEPT | uit |
| 01-12 | mgmt-ai-HTTPS-ALLOW | mgmt.10 – ai-server.60 | beheer-pc (172.16.10.50/32) – ai-server | HTTPS | ACCEPT | uit |

**Screenshot:**
![users-ai-HTTPS-ALLOW](screenshots/07-fortigate-users-ai-https.png)
![mgmt-ai-SSH-ALLOW](screenshots/08-fortigate-mgmt-ai-ssh.png)
![ai-wan-ALLOW](screenshots/09-fortigate-ai-wan.png)
![mgmt-ai-HTTPS-ALLOW](screenshots/10-fortigate-mgmt-ai-https.png) [screenshot maken]
![ai-mgmt-DNS-ALLOW](screenshots/11-fortigate-ai-mgmt-dns.png) [screenshot maken]

**Waarom?**
- Gebruikers (VLAN 30) mogen alleen HTTPS naar de server, voor de wiki's.
- Beheer gaat via SSH vanuit VLAN 10. Eerst was die regel tijdelijk; sinds 2 december is hij blijvend, omdat ai-pc geen Tailscale gebruikt.
- De server heeft internet nodig voor updates, images en modellen, en NTP voor de juiste tijd (2FA-codes).
- De server gebruikt de interne DNS-server 172.16.10.10 in VLAN 10.
- mgmt-ai-HTTPS-ALLOW kwam erbij omdat de beheer-pc in VLAN 10 staat en de wiki anders niet kon openen (zie hoofdstuk 6).

### Stap 6 – Configureer het BIOS (0.3)

**Actie:** Ik werk het BIOS bij met Q-Flash en zet de instellingen voor een server. BIOS-versie: [invullen]
**Command:** Niet van toepassing: dit gaat in het BIOS.

| Instelling | Waarde |
|---|---|
| AMD CPU fTPM | Enabled |
| CSM Support | Disabled |
| AC BACK | Always On |
| Wi-Fi en Bluetooth | Uit |
| Above 4G Decoding en Re-Size BAR | Enabled |
| Administrator Password | Ingesteld, uit de kluis |
| EXPO | XMP 1 |

**Screenshot:**
![BIOS](screenshots/12-bios.png) [screenshot maken]

**Waarom?** De TPM is nodig om de schijf automatisch te ontgrendelen (stap 11). Controle: Secure Boot en de TPM zijn actief, en het BIOS ziet 64 GB geheugen, beide NVMe-schijven en de videokaart. Met AC BACK gaat de server na een stroomstoring vanzelf weer aan. Wi-Fi en Bluetooth uit, zodat er geen verbinding buiten de FortiGate om is. De BIOS-update moet vóór het koppelen van de TPM, anders vraagt de server daarna om het reservewachtwoord.

### Stap 7 – Controleer de installatiestick (0.4)

**Actie:** Ik download Ubuntu Server 26.04 LTS, controleer het controlegetal en zet het met Rufus op een USB-stick.
**Tool:** PowerShell, Rufus
**Command:**

```
Get-FileHash "$HOME\Downloads\ubuntu-26.04-live-server-amd64.iso" -Algorithm SHA256
Select-String -Path "$HOME\Downloads\SHA256SUMS" -Pattern "live-server-amd64"
```

**Screenshot:**
![Controlegetal van de iso](screenshots/13-iso-controle.png) [screenshot maken]

**Waarom?** Met het controlegetal weet ik zeker dat de download echt van Ubuntu komt en niet beschadigd is. De installer moet starten met Secure Boot aan. Uitkomst: [invullen].

### Stap 8 – Installeer Ubuntu Server 26.04 met RAID 1, LUKS en LVM (1.1 tot en met 1.3)

**Actie:** Ik installeer Ubuntu Server op de twee NVMe-schijven, met deze indeling. De OpenSSH-server vink ik aan.

| Onderdeel | Op | Koppelpunt |
|---|---|---|
| EFI-partitie (ESP) | elke NVMe apart | /boot/efi |
| md1: RAID 1, 2 GB, ext4 | beide NVMe | /boot |
| md0: RAID 1, met LUKS-versleuteling en daarin LVM vg0 | beide NVMe | – |
| Logisch volume root, 1 TB, ext4 | vg0 op md0 | / |

**Tool:** Ubuntu-installer
**Command:** Niet van toepassing: dit gaat in de installer (Custom storage layout).
**Screenshot:** Niet van toepassing: de installer is klaar; het resultaat staat op de schermafbeelding van stap 10.
**Waarom?** Met RAID 1 blijft de server werken als één schijf kapotgaat. Met LUKS zijn de gegevens onleesbaar als iemand een schijf meeneemt. Het LUKS-wachtwoord is het reservewachtwoord; dat staat in de kluis.

### Stap 9 – Configureer het netwerk van de server

**Actie:** Ik geef de server een vast adres: 172.16.60.10/24, gateway 172.16.60.1, DNS 9.9.9.9 en 172.16.10.10.
**Command:** [invullen: hoe ik het netwerk heb ingesteld]

Controle:

```
ip -br addr
ip route | grep default
```

**Screenshot:**
![Netwerk van de server](screenshots/14-netwerk-server.png) [screenshot maken]

**Waarom?** De FortiGate-policies gelden voor 172.16.60.10, dus de server moet altijd op dat adres staan. De netwerkkaart (Realtek RTL8125D) werkte eerst niet; zie hoofdstuk 6.

### Stap 10 – Controleer de installatie en installeer de updates (1.4)

**Actie:** Ik werk het systeem bij, zet de tijdzone en controleer RAID, schijven en tijd.
**Command:**

```
sudo apt update && sudo apt full-upgrade -y
sudo timedatectl set-timezone Europe/Amsterdam
sudo reboot
```

Na de herstart:

```
cat /proc/mdstat
lsblk -o NAME,SIZE,TYPE,FSTYPE,MOUNTPOINTS
timedatectl
```

**Screenshot:**
![RAID en schijven](screenshots/15-raid-lsblk.png)

**Waarom?** Zo controleer ik dat de installatie klopt: md0 en md1 tonen `[UU]`, md0 is `crypto_LUKS` met vg0-root op `/`, en de klok is gesynchroniseerd (nodig voor 2FA). Uitkomst: [invullen].

### Stap 11 – Configureer de TPM-ontgrendeling met Clevis (1.5)

**Actie:** Ik koppel de LUKS-versleuteling aan de TPM, zodat de server zelf opstart. [invullen: uitgevoerd?]
**Tool:** Clevis
**Command:**

```
ls /dev/tpm*
sudo apt install -y clevis clevis-luks clevis-tpm2 clevis-initramfs
sudo blkid -t TYPE=crypto_LUKS
sudo clevis luks bind -d /dev/md0 tpm2 '{"pcr_bank":"sha256","pcr_ids":"7"}'
sudo update-initramfs -u -k all
sudo clevis luks list -d /dev/md0
sudo reboot
```

Daarna het reservewachtwoord testen:

```
sudo cryptsetup luksOpen --test-passphrase --verbose /dev/md0
```

**Screenshot:**
![Clevis](screenshots/16-clevis.png) [screenshot maken]

**Waarom?** Zonder TPM moet iemand bij elke herstart het wachtwoord typen. Dan komt de server na een stroomstoring niet vanzelf terug. PCR 7 is gekoppeld aan Secure Boot: wordt daaraan geknoeid, dan vraagt de server weer om het reservewachtwoord.

### Stap 12 – Configureer de accounts en SSH-sleutels (1.6)

**Actie:** Ik maak persoonlijke accounts voor mij en Jan (`yehor` en `jan`), zet onze SSH-sleutels erop en zet inloggen met een wachtwoord en als root uit. Dit deden we op 25 november.
**Tool:** PowerShell (ssh-keygen, scp), sshd
**Command:**

Op de eigen pc:

```
ssh-keygen -t ed25519 -C "<naam>@bedrijfswiki-beheer"
scp $env:USERPROFILE\.ssh\id_ed25519.pub <naam>@172.16.60.10:sleutel.pub
```

Op de server:

```
mkdir -p ~/.ssh && chmod 700 ~/.ssh
tr -d '\r' < ~/sleutel.pub >> ~/.ssh/authorized_keys
chmod 600 ~/.ssh/authorized_keys && rm ~/sleutel.pub
```

Daarna:

```
sudo tee /etc/ssh/sshd_config.d/10-beheer.conf > /dev/null <<'EOF'
PasswordAuthentication no
KbdInteractiveAuthentication no
PermitRootLogin no
AllowUsers yehor jan
EOF
sudo sshd -t && sudo systemctl restart ssh
```

**Screenshot:**
![SSH alleen met sleutel](screenshots/17-ssh-sleutel.png)

**Waarom?** Iedere beheerder heeft een eigen account, zodat in de logboeken staat wie wat deed. Met alleen sleutels werkt wachtwoorden raden niet meer. Controle: `ssh -o PubkeyAuthentication=no <naam>@172.16.60.10` wordt geweigerd.

### Stap 13 – Configureer de firewall ufw (1.7)

**Actie:** Ik laat alleen SSH binnen, en alleen vanaf de beheer-pc (172.16.10.50).
**Tool:** ufw
**Command:**

```
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow from 172.16.10.50 to any port 22 proto tcp
sudo ufw enable
sudo ufw status verbose
```

**Screenshot:**
![ufw status](screenshots/18-ufw-status.png)

**Waarom?** Een tweede laag naast de FortiGate. Docker kan ufw omzeilen voor poorten die een container publiceert. Daarom publiceert alleen Caddy een poort op het LAN-adres (443); de rest staat alleen op 127.0.0.1 of op interne netwerken.

### Stap 14 – Configureer automatische beveiligingsupdates (1.8)

**Actie:** Jan Brouwers controleerde op 25 november dat unattended-upgrades aan staat. Automatisch herstarten blijft uit.
**Command:**

```
systemctl status unattended-upgrades --no-pager
```

**Screenshot:**
![unattended-upgrades](screenshots/19-unattended-upgrades.png)

**Waarom?** Beveiligingsupdates komen er zo vanzelf op. Herstarten doen we zelf, op een moment dat het uitkomt (`cat /var/run/reboot-required`).

### Stap 15 – Installeer Tailscale voor beheer op afstand (1.9)

**Actie:** Ik installeerde op 23 november Tailscale op de server. Op 2 december besloten we dat ai-pc zonder Tailscale draait: SSH kan alleen nog vanaf de beheer-pc. [invullen: Tailscale verwijderd?]
**Command:**

```
curl -fsSL https://tailscale.com/install.sh | sh
sudo tailscale up
tailscale ip -4
```

Verwijderen: [invullen]

**Screenshot:**
![Tailscale verwijderd](screenshots/20-tailscale-verwijderd.png) [screenshot maken]

**Waarom?** Tailscale gaf beheer op afstand, maar het is ook een weg naar de server buiten de FortiGate om. Met alleen SSH vanaf de beheer-pc is er één gecontroleerde beheerweg. Daardoor vervallen handboekstap 1.9 en 5.14.

### Stap 16 – Test de RAID (1.10)

**Actie:** Ik haal één schijf eruit, start de server, plaats de schijf terug en voeg de partities weer toe.
**Command:**

```
cat /proc/mdstat
lsblk
sudo mdadm --manage /dev/md1 --add /dev/<nvmeXn1p2>
sudo mdadm --manage /dev/md0 --add /dev/<nvmeXn1p3>
watch cat /proc/mdstat
```

**Screenshot:**
![RAID-test](screenshots/21-raid-test.png)

**Waarom?** Pas als ik het herstel een keer heb gedaan, weet ik dat de RAID werkt en hoe ik een kapotte schijf vervang. Met één schijf eruit moet `cat /proc/mdstat` `[U_]` of `[_U]` tonen, en na het terugzetten weer `[UU]`. Uitkomst: [invullen: welke schijf eruit, en de uitvoer van `cat /proc/mdstat` daarna]

### Stap 17 – Installeer de NVIDIA-driver (2.1)

**Actie:** Jan Brouwers installeerde op 23 november de NVIDIA-driver (versie die eindigt op `-server-open`).
**Command:**

```
sudo ubuntu-drivers list --gpgpu
sudo ubuntu-drivers install --gpgpu nvidia:595-server-open
sudo apt install -y nvidia-utils-595-server
sudo reboot
```

Na de herstart:

```
nvidia-smi
cat /proc/driver/nvidia/version
mokutil --sb-state
```

**Screenshot:**
![nvidia-smi](screenshots/22-nvidia-smi.png)

**Waarom?** vLLM heeft de GPU nodig. De open kernelmodule werkt met Secure Boot. Controle: RTX PRO 4500 met ongeveer 32 GB en `SecureBoot enabled`. Geïnstalleerde versie: [invullen].

### Stap 18 – Installeer Docker Engine en Compose (2.2)

**Actie:** Jan Brouwers installeerde op 25 november Docker uit de pakketbron van Docker en begrensde de logbestanden.
**Command:**

Pakketbron van Docker toevoegen:

```
sudo apt install -y ca-certificates curl
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
sudo chmod a+r /etc/apt/keyrings/docker.asc
sudo tee /etc/apt/sources.list.d/docker.sources > /dev/null <<EOF
Types: deb
URIs: https://download.docker.com/linux/ubuntu
Suites: $(. /etc/os-release && echo "${UBUNTU_CODENAME:-$VERSION_CODENAME}")
Components: stable
Signed-By: /etc/apt/keyrings/docker.asc
EOF
sudo apt update
```

Docker installeren, logbestanden begrenzen en testen:

```
sudo apt install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
sudo tee /etc/docker/daemon.json > /dev/null <<'EOF'
{
"log-driver": "local",
"log-opts": { "max-size": "10m", "max-file": "3" }
}
EOF
sudo systemctl restart docker
sudo docker run --rm hello-world
sudo docker compose version
```

**Screenshot:**
![Docker](screenshots/23-docker-hello.png)

**Waarom?** Alle diensten draaien in containers met Docker Compose. Begrensde logbestanden voorkomen dat de schijf volloopt. Niemand staat in de groep docker, want dat staat gelijk aan root; we gebruiken `sudo docker`.

### Stap 19 – Installeer de NVIDIA Container Toolkit (2.3)

**Actie:** Jan Brouwers installeerde op 25 november de Container Toolkit, zodat containers de GPU kunnen gebruiken.
**Command:**

```
curl -fsSL https://nvidia.github.io/libnvidia-container/gpgkey | sudo gpg --dearmor -o /usr/share/keyrings/nvidia-container-toolkit-keyring.gpg
curl -s -L https://nvidia.github.io/libnvidia-container/stable/deb/nvidia-container-toolkit.list | sed 's#deb https://#deb [signed-by=/usr/share/keyrings/nvidia-container-toolkit-keyring.gpg] https://#g' | sudo tee /etc/apt/sources.list.d/nvidia-container-toolkit.list
sudo apt update
sudo apt install -y nvidia-container-toolkit
sudo nvidia-ctk runtime configure --runtime=docker
sudo systemctl restart docker
sudo docker run --rm --runtime=nvidia --gpus all ubuntu nvidia-smi
```

**Screenshot:**
![Container Toolkit](screenshots/24-container-toolkit.png)

**Waarom?** Zonder de toolkit ziet de vLLM-container de GPU niet. Controle: de testcontainer toont dezelfde kaart als `nvidia-smi` op de server.

### Stap 20 – Configureer de mappen in /srv/bedrijfswiki (3.1)

**Actie:** Ik zet de map BedrijfsWiki-installatie met WinSCP in mijn thuismap op de server en kopieer de mappen naar `/srv/bedrijfswiki`, met root als eigenaar. Een kopie van die map, zonder geheimen, staat in [configs/BedrijfsWiki-installatie/](configs/BedrijfsWiki-installatie/).
**Tool:** WinSCP (overdrachtsmodus Binair)
**Command:**

```
sudo mkdir -p /srv/bedrijfswiki
sudo cp -r ~/BedrijfsWiki-installatie/{ai,proxy,addit,nedinsco,portainer} /srv/bedrijfswiki/
sudo chown -R root:root /srv/bedrijfswiki
sudo find /srv/bedrijfswiki -name '*.sh' -exec sed -i 's/\r$//' {} +
ls /srv/bedrijfswiki
```

**Screenshot:**
![Mappen in /srv/bedrijfswiki](screenshots/25-srv-mappen.png)

**Waarom?** Elke dienst heeft een eigen map met een eigen compose-bestand: ai, proxy, addit, nedinsco en portainer. Met root als eigenaar kan een gewoon account de instellingen niet wijzigen. `sed` haalt Windows-regeleinden uit de scripts.

### Stap 21 – Configureer en start vLLM (3.2 tot en met 3.4)

**Actie:** Ik vul de vLLM-versie in (v0.34.0), maak een API-sleutel, download de twee modellen in het volume `ai_modellen` en start vllm-chat en vllm-embed.
**Tool:** Docker Compose, openssl
**Command:**

```
cd /srv/bedrijfswiki/ai
sudo nano .env
sudo cp vllm.env.voorbeeld vllm.env && sudo chmod 600 vllm.env
openssl rand -hex 32
sudo nano vllm.env
```

Modellen downloaden:

```
sudo docker compose create
V=$(grep '^VLLM_VERSIE=' .env | cut -d= -f2)
for M in RedHatAI/Mistral-Small-3.2-24B-Instruct-2506-NVFP4 BAAI/bge-m3; do
sudo docker run --rm --entrypoint python3 -v ai_modellen:/root/.cache/huggingface vllm/vllm-openai:$V -c "from huggingface_hub import snapshot_download; snapshot_download('$M')"
done
```

Starten:

```
sudo docker compose up -d
sudo docker compose logs -f vllm-chat
sudo docker compose ps
nvidia-smi
```

**Screenshot:**
![vLLM draait (vllm-chat en vllm-embed Up)](screenshots/26-vllm-ps.png)

**Waarom?** vLLM is gebouwd voor meerdere gebruikers tegelijk, beter dan Ollama. Mistral Small 3.2 is een Europees model (Mistral AI, Frankrijk) dat goed Nederlands kan; de 4-bitversie (NVFP4) past met BGE-M3 samen in 32 GB. vLLM draait zonder internet (`HF_HUB_OFFLINE=1`) en alleen op de interne netwerken ai-addit en ai-nedinsco, met een API-sleutel. vllm-chat draait met `--tokenizer-mode hf` (zie hoofdstuk 6).

### Stap 22 – Test vLLM via de OpenAI-API (3.5 tot en met 3.7)

**Actie:** Ik test een vraag in het Nederlands en het Engels, een embedding, een vraag zonder sleutel, een afbeelding, gelijktijdige vragen en een poortscan. [invullen: uitgevoerd?]
**Command:**

```
KEY=$(sudo grep '^VLLM_API_KEY=' /srv/bedrijfswiki/ai/vllm.env | cut -d= -f2-)
C="sudo docker run --rm --network ai-addit curlimages/curl:8.11.1 -s"
$C http://vllm-chat:8000/v1/chat/completions -H "Authorization: Bearer $KEY" -H "Content-Type: application/json" -d '{"model":"mistral-small","messages":[{"role":"user","content":"Leg in twee zinnen uit wat koudgewalst staal is."}],"max_tokens":200}'
$C http://vllm-embed:8000/v1/embeddings -H "Authorization: Bearer $KEY" -H "Content-Type: application/json" -d '{"model":"bge-m3","input":"Hoe werkt koudgewalst staal?"}' | python3 -c "import sys,json; print(len(json.load(sys.stdin)['data'][0]['embedding']))"
$C -o /dev/null -w "%{http_code}\n" http://vllm-chat:8000/v1/models
```

Poortscan vanaf een kantoor-pc:

```
nmap -Pn 172.16.60.10
```

**Screenshot:**
![Test van vLLM](screenshots/27-vllm-test.png) [screenshot maken]

**Waarom?** Zo bewijs ik dat de AI werkt (zinnige antwoorden, 1024 getallen), dat een vraag zonder sleutel geweigerd wordt (401) en dat poort 8000 van buiten niet bereikbaar is. Uitkomsten en tijden: [invullen].

### Stap 23 – Installeer Portainer (5.12)

**Actie:** Ik installeerde op 25 november Portainer CE. Het beheerwachtwoord staat in `secrets/portainer_admin.txt` en in KeePassXC.
**Command:**

```
cd /srv/bedrijfswiki/portainer
sudo mkdir -p secrets && sudo chmod 700 secrets
openssl rand -hex 16 | sudo tee secrets/portainer_admin.txt > /dev/null
sudo chmod 600 secrets/portainer_admin.txt
sudo nano .env
sudo docker compose up -d
```

Op de beheer-pc, via een SSH-tunnel:

```
ssh -L 9443:127.0.0.1:9443 yehor@172.16.60.10
```

**Screenshot:**
![Portainer via de tunnel](screenshots/28-portainer.png)

**Waarom?** Portainer geeft een overzicht van de containers. Wie in Portainer zit, is in feite root (Portainer heeft de Docker-socket). Daarom luistert het alleen op 127.0.0.1:9443 en is het alleen via een SSH-tunnel bereikbaar.

### Stap 24 – Configureer de nieuwe backend en de website voor PostgreSQL (fase 4)

**Actie:** Ik schreef met Claude Code een nieuwe backend (Python 3.13, FastAPI) en bouwde de website om van MySQL naar PostgreSQL.
**Tool:** Claude Code, Git
**Command:** Niet van toepassing: dit is code. Het bewijs is de commit in Git:

```
git log --oneline -1 396a2c9
```

**Screenshot:** Niet van toepassing: de wijzigingen staan in Git (commit 396a2c9, "Overstap naar Postgresql").
**Waarom?** De oude opzet gebruikte Ollama en MySQL. De nieuwe backend praat via de OpenAI-API met vLLM en met Qdrant via een API-sleutel. Wachtwoorden worden opgeslagen met Argon2id, en na 5 mislukte pogingen wordt inloggen geblokkeerd. Het image draait niet als root en installeert alleen pakketten met een kloppend controlegetal.

### Stap 25 – Maak verbinding met WinSCP en zet broncode en bestanden op de server (Vooraf)

**Actie:** Ik zet met WinSCP de map BedrijfsWiki-installatie in `~/BedrijfsWiki-installatie`, de backend in `~/bron/backend` en de website in `~/bron/website`. Daarna zet ik alleen de nieuwe bestanden op hun plek.
**Tool:** WinSCP (overdrachtsmodus Binair)
**Command:**

```
cd ~/BedrijfsWiki-installatie
sudo cp addit/backend.env.voorbeeld /srv/bedrijfswiki/addit/
sudo cp nedinsco/backend.env.voorbeeld /srv/bedrijfswiki/nedinsco/
sudo find /srv/bedrijfswiki -type f -not -path '*/secrets/*' -exec sed -i 's/\r$//' {} +
```

**Screenshot:**
![Broncode op de server](screenshots/29-winscp-bron.png)

**Waarom?** Ik kopieer niet de hele map opnieuw naar `/srv/bedrijfswiki`, want dan overschrijf ik bestanden die ik daar al heb ingevuld. Bestanden met geheimen (`.env` met sleutels, `secrets/`) gaan nooit van de pc naar de server.

### Stap 26 – Configureer de wachtwoorden en sleutels van Addit (5.1 en 5.2)

**Actie:** Ik maak vier databasewachtwoorden, nieuwe sleutels voor Qdrant en de backend, en koppel ze in qdrant.env, backend.env en web.env zonder iets over te typen. E-mail zet ik op `log`, want er is nog geen mailserver.
**Tool:** openssl, sed, controleer-sleutels.sh
**Command:**

```
cd /srv/bedrijfswiki/addit
sudo mkdir -p secrets && sudo chmod 700 secrets
for s in pg_superuser pg_web_app pg_backend_app pg_backup; do openssl rand -hex 24 | sudo tee secrets/$s.txt > /dev/null; done
sudo sh -c 'chmod 644 secrets/*.txt'
sudo chmod 755 initdb initdb/*.sh
```

Daarna maak ik de sleutels voor Qdrant en de backend, koppel ik alles in de drie instellingenbestanden en controleer ik het resultaat. Dit blok staat ook als script in [scripts/koppel-sleutels.sh](scripts/koppel-sleutels.sh):

```
cd /srv/bedrijfswiki/addit
for f in qdrant backend web; do sudo cp $f.env.voorbeeld $f.env; sudo chmod 600 $f.env; done
sudo sed -i "s|^QDRANT__SERVICE__API_KEY=.*|QDRANT__SERVICE__API_KEY=$(openssl rand -hex 32)|" qdrant.env
sudo sed -i "s|^QDRANT__SERVICE__READ_ONLY_API_KEY=.*|QDRANT__SERVICE__READ_ONLY_API_KEY=$(openssl rand -hex 32)|" qdrant.env
AK=$(openssl rand -hex 32)
PG=$(sudo cat secrets/pg_backend_app.txt)
WP=$(sudo cat secrets/pg_web_app.txt)
QK=$(sudo grep '^QDRANT__SERVICE__API_KEY=' qdrant.env | cut -d= -f2-)
LK=$(sudo grep '^VLLM_API_KEY=' ../ai/vllm.env | cut -d= -f2-)
sudo sed -i -e "s|^API_KEY=.*|API_KEY=$AK|" -e "s|<wachtwoord>|$PG|" -e "s|^QDRANT_API_KEY=.*|QDRANT_API_KEY=$QK|" -e "s|^LLM_API_KEY=.*|LLM_API_KEY=$LK|" backend.env
sudo sed -i -e "s|^WIKI_API_KEY=.*|WIKI_API_KEY=$AK|" -e "s|^DB_PASS=.*|DB_PASS=$WP|" web.env
unset AK PG WP QK LK
sudo sed -i -e 's/^MAIL_TRANSPORT=.*/MAIL_TRANSPORT=log/' -e 's/^\(MAIL_FROM\|SMTP_HOST\|SMTP_USER\|SMTP_PASS\)=.*/\1=/' web.env
sudo grep -n '^[^#]*<' qdrant.env backend.env web.env
sudo bash ~/BedrijfsWiki-installatie/beheer/controleer-sleutels.sh
```

**Screenshot:**
![controleer-sleutels Addit](screenshots/30-controleer-sleutels-addit.png) [screenshot maken]

De uitvoer van controleer-sleutels.sh staat in [results/controleer-sleutels-addit.txt](results/controleer-sleutels-addit.txt).

**Waarom?** Elke klant krijgt eigen, nieuwe geheimen. Door ze met opdrachten te koppelen, staat er geen sleutel op het scherm of in de chat. `unset` haalt de sleutels daarna uit het geheugen van de shell. De map `secrets` is alleen voor root (700); de bestanden zijn leesbaar voor de container (644). De `grep` op `<` vindt plekhouders die niet zijn vervangen. controleer-sleutels.sh toont alleen OK of FOUT, nooit de sleutels zelf. Uitkomst op 1 december: alles in orde. Alle waarden staan in KeePassXC.

### Stap 27 – Start Caddy (5.3)

**Actie:** Ik vul de Caddy-versie (2.11.9) en het LAN-adres in en start Caddy.
**Tool:** Docker Compose
**Command:**

```
cd /srv/bedrijfswiki/proxy
sudo nano .env
sudo docker compose up -d
sudo docker compose ps
sudo docker network ls | grep -E 'proxy|ai-'
sudo ss -tlnp | grep -E ':443 |:808[12] '
```

**Screenshot:**
![Caddy gestart](screenshots/31-caddy-start.png)

**Waarom?** Caddy is de enige ingang: HTTPS op 172.16.60.10:443 met een eigen CA, voor addit.wiki.internal en nedinsco.wiki.internal. De poorten 8081 en 8082 staan alleen op 127.0.0.1. Caddy maakt ook de netwerken addit-proxy en nedinsco-proxy. De `502` onderaan de schermafbeelding is normaal: de website draaide toen nog niet.

### Stap 28 – Start het bouwen van de images (5.4)

**Actie:** Ik bouw de images van de backend en de website één keer, voor beide klanten, en vul de versies in.
**Command:**

```
cd ~/bron/backend && sudo docker build -t bedrijfswiki-backend:2026.12.1 .
cd ~/bron/website && sudo docker build -f docker/Dockerfile -t bedrijfswiki-web:2026.12.1 .
sudo docker image ls | grep bedrijfswiki
cd /srv/bedrijfswiki/addit
sudo sed -i -e 's/^POSTGRES_VERSIE=.*/POSTGRES_VERSIE=18.7/' -e 's/^QDRANT_VERSIE=.*/QDRANT_VERSIE=v1.20.2/' -e 's/^BACKEND_VERSIE=.*/BACKEND_VERSIE=2026.12.1/' -e 's/^WEB_VERSIE=.*/WEB_VERSIE=2026.12.1/' .env
sudo cat .env
```

**Screenshot:**
![Images](screenshots/32-images.png)

**Waarom?** Vaste versienummers in plaats van `latest`, zodat ik altijd weet wat er draait en kan terugrollen. Uitkomst: `.env` van Addit toont POSTGRES_VERSIE=18.7, QDRANT_VERSIE=v1.20.2, BACKEND_VERSIE=2026.12.1 en WEB_VERSIE=2026.12.1.

### Stap 29 – Start PostgreSQL en Qdrant en maak de tabellen (5.5 en 5.6)

**Actie:** Ik start de database en de zoekindex van Addit, controleer rollen en sleutel, en maak de lege tabellen.
**Command:**

```
cd /srv/bedrijfswiki/addit
sudo docker compose up -d postgres qdrant
sudo docker compose logs postgres | grep -E "initdb|ready to accept"
sudo docker compose exec postgres psql -U postgres -d wiki -c '\du' -c '\dn'
sudo docker compose exec -T postgres psql -U postgres -d wiki -v ON_ERROR_STOP=1 < ~/bron/backend/migraties/inhoud.sql
sudo docker compose exec -T postgres psql -U postgres -d wiki -v ON_ERROR_STOP=1 < ~/bron/website/migraties/beheer.sql
sudo docker compose exec postgres psql -U postgres -d wiki -c '\dt inhoud.*' -c '\dt beheer.*'
```

**Screenshot:**
![Tabellen](screenshots/33-postgres-tabellen.png)

De uitvoer van `\dt` staat in [results/tabellen-addit.txt](results/tabellen-addit.txt).

**Waarom?** Elke toepassing krijgt een eigen databaserol met alleen de rechten die nodig zijn: wiki_owner, web_app, backend_app en backup. Uitkomst: 4 tabellen in schema inhoud en 14 in schema beheer, eigenaar wiki_owner. Qdrant geeft met de sleutel een lege lijst en weigert zonder sleutel.

### Stap 30 – Start de backend en de website van Addit (5.7)

**Actie:** Ik start de hele stack van Addit en controleer de koppelingen.
**Command:**

```
sudo docker compose up -d
sudo docker compose ps
sudo docker compose logs --tail 50 backend web
sudo docker compose exec backend python -m wiki.beheer controle
```

**Screenshot:**
![Controle Addit](screenshots/34-addit-controle.png)

De uitvoer van `compose ps`, de logboeken en de controle staat in [results/controle-addit.txt](results/controle-addit.txt).

**Waarom?** De controle test in één keer instellingen, database, zoekindex, embeddings en chatmodel. Uitkomst op 1 december: vier containers (postgres, backend en web healthy), collectie wiki_addit (1024 dimensies), vijf keer [OK] en "Alles in orde."

### Stap 31 – Configureer DNS, HTTPS vanaf de beheer-pc en het rootcertificaat (5.9)

**Actie:** Ik maak in de interne DNS de zone wiki.internal met A-records voor addit en nedinsco naar 172.16.60.10. De FortiGate-regel mgmt-ai-HTTPS-ALLOW komt erbij (stap 5). Daarna haal ik het rootcertificaat van Caddy op.
**Command:**

```
Resolve-DnsName addit.wiki.internal
Test-NetConnection addit.wiki.internal -Port 443
```

Rootcertificaat:

```
cd /srv/bedrijfswiki/proxy
sudo docker compose cp caddy:/data/caddy/pki/authorities/local/root.crt ~/bedrijfswiki-root.crt
```

Op de pc, in PowerShell als beheerder:

```
certutil -addstore -f Root bedrijfswiki-root.crt
```

[invullen: rootcertificaat geïnstalleerd?]

**Screenshot:**
![Time-out vóór de FortiGate-regel](screenshots/35-https-timeout.png)
![DNS-records addit en nedinsco in de zone wiki.internal](screenshots/36-dns-records.png)
![Wiki zonder certificaatwaarschuwing](screenshots/36-dns-certificaat.png) [screenshot maken]

De uitvoer van `Test-NetConnection` na de nieuwe regel staat in [results/test-netconnection-https.txt](results/test-netconnection-https.txt).

**Waarom?** Met de namen hoeven gebruikers geen IP-adres te typen, en het certificaat hoort bij de naam. Het rootcertificaat van de eigen CA moet op de pc's staan, anders geeft de browser een waarschuwing. Uitkomst: DNS geeft 172.16.60.10, en na mgmt-ai-HTTPS-ALLOW geeft `Test-NetConnection` vanaf 172.16.10.50 `TcpTestSucceeded : True`.

### Stap 32 – Configureer de omgeving van Nedinsco (5.1 tot en met 5.7)

**Actie:** Op 2 december deed ik stap 26 tot en met 30 opnieuw voor Nedinsco, in `/srv/bedrijfswiki/nedinsco`, met nieuwe wachtwoorden en sleutels. Caddy en de images bestonden al.
**Command:** Dezelfde opdrachten als stap 26, 29 en 30, met `cd /srv/bedrijfswiki/nedinsco` in plaats van `cd /srv/bedrijfswiki/addit`. In [scripts/koppel-sleutels.sh](scripts/koppel-sleutels.sh) pas ik alleen de cd-regel aan.

controleer-sleutels.sh gaf bij Nedinsco eerst een fout ([results/controleer-sleutels-nedinsco-fout.txt](results/controleer-sleutels-nedinsco-fout.txt)). Die heb ik opgelost met [scripts/herstel-backend-env-nedinsco.sh](scripts/herstel-backend-env-nedinsco.sh); zie hoofdstuk 6.

**Screenshot:**
![Wachtwoorden Nedinsco](screenshots/37-nedinsco-secrets.png)
![Controle Nedinsco: controleer-sleutels.sh geeft Alles in orde](screenshots/38-nedinsco-controle.png)

**Waarom?** Nedinsco krijgt een volledig eigen omgeving. Is er bij de ene klant iets mis, dan raakt dat de andere niet. De schermafbeelding toont de vier wachtwoordbestanden (eigenaar root) en de chmod-fout die in hoofdstuk 6 staat.

### Stap 33 – Test de scheiding tussen Addit en Nedinsco (5.8)

**Actie:** Ik probeer vanuit de backend van de ene klant de database van de andere te bereiken, in beide richtingen.
**Command:**

```
sudo docker exec addit-backend python3 -c "import socket; socket.create_connection(('nedinsco-postgres', 5432), 3)"
sudo docker exec nedinsco-backend python3 -c "import socket; socket.create_connection(('addit-postgres', 5432), 3)"
```

Deze twee opdrachten staan ook in [scripts/scheidingstest-klanten.sh](scripts/scheidingstest-klanten.sh).

**Screenshot:**
![Scheidingstest met busybox (handboek 5.8): vanuit addit-intern en addit-proxy zijn nedinsco-postgres en nedinsco-web onbekend](screenshots/39-scheiding.png)

**Waarom?** Dit bewijst dat de klanten op netwerkniveau gescheiden zijn. Beide opdrachten moeten een fout geven (naam onbekend of geen verbinding). Uitkomst: vanuit de netwerken van Addit geeft `ping` op nedinsco-postgres en nedinsco-web `bad address` (zie de screenshot, gemaakt met busybox zoals in handboek 5.8). De andere richting en de python3-variant: [invullen].

### Stap 34 – Configureer de eerste beheerders met 2FA (5.10)

**Actie:** Ik zet registratie tijdelijk aan, registreer het bedrijf en de eerste beheerder, zet 2FA aan, maak een tweede beheerder en zet registratie weer uit. Dit deed ik bij Addit en Nedinsco.
**Command:**

```
cd /srv/bedrijfswiki/addit
sudo sed -i 's/^REGISTRATION_ENABLED=.*/REGISTRATION_ENABLED=1/' web.env
sudo docker compose up -d web
```

Registreren op `https://addit.wiki.internal/register.php`, daarna 2FA bij Instellingen - Tweestapsverificatie. Dan:

```
sudo sed -i 's/^REGISTRATION_ENABLED=.*/REGISTRATION_ENABLED=0/' web.env
sudo docker compose up -d web
```

**Screenshot:**
![Eerste beheerder van Addit geregistreerd](screenshots/40-registratie-addit.png)
![Eerste beheerder van Nedinsco geregistreerd](screenshots/40-registratie-nedinsco.png)
![Inloggen vraagt om de 2FA-code](screenshots/40-2fa.png) [screenshot maken]

**Waarom?** Registratie staat alleen open zolang het nodig is; daarna kan niemand zelf een account aanmaken. Met 2FA is een gestolen wachtwoord niet genoeg. Controle: inloggen vraagt om de code, en register.php laat geen nieuwe registratie meer toe.

### Stap 35 – Configureer de FortiGate voor Wazuh

**Actie:** Voor monitoring met Wazuh (op monitoring01, 172.16.20.16) maak ik de dienst WAZUH-AGENT (TCP 1514 tot en met 1515). De policies volgen nog. [invullen]
**Tool:** Webinterface van de FortiGate
**Command:** Niet van toepassing: dit gaat in Policy & Objects - Services.
**Screenshot:**
![Dienst WAZUH-AGENT](screenshots/41-fortigate-wazuh-dienst.png)

**Waarom?** Met Wazuh zie ik op één plek wat er op de server gebeurt. De agent op ai-pc maakt zelf verbinding met monitoring01, dus op ai-pc hoeft geen poort open.

### Nog niet uitgevoerd

| Handboekstap | Waarom nog niet |
|---|---|
| 5.11 E-mail testen | Er is nog geen mailserver; e-mail staat op `log`. |
| 5.13 Brondocumenten uploaden | [invullen] |
| 5.14 Toegang voor testers (Tailscale Serve) | Vervallen: ai-pc draait zonder Tailscale (besluit van 2 december). |
| 5.15 Automatisch opstarten en herstarttest | [invullen] |
| 5.16 Testen van fase 5 | [invullen] |
| Fase 6 Back-ups en meldingen | Uitgesteld (besluit van 30 november); tot dan een handmatige dump voor elke wijziging. |
| Fase 7 Eindtest en livegang | Komt na fase 6 en de pentest op de Jetson. |

---

## 5. Analyse en bevindingen

**Netwerkgegevens**

| Gegeven | Waarde |
|---|---|
| VLAN | 60 (AI-SERVER) |
| IP-adres server | 172.16.60.10/24 |
| Gateway | 172.16.60.1 (FortiGate, ai-server.60 op internal1) |
| DNS-servers | 9.9.9.9 en 172.16.10.10 |
| Switchpoort server | SW02 Gi1/0/25 |
| Trunks met VLAN 60 | SW02 Gi1/0/1, SW01 Gi1/0/13, SW01 naar de FortiGate |
| Beheer-pc | 172.16.10.50 (VLAN 10) |
| Namen | addit.wiki.internal, nedinsco.wiki.internal |
| Luisterende poorten (Caddy) | 172.16.60.10:443, 127.0.0.1:8081, 127.0.0.1:8082 |
| Portainer | 127.0.0.1:9443 |

**Loggegevens**
- Logboek van de FortiGate: [invullen].
- Logboek van de backend en de website: `sudo docker compose logs`. Bij de start staat er "gestart voor klant addit" (en nedinsco). De logregels van Addit staan in [results/controle-addit.txt](results/controle-addit.txt).
- Logboek in de wiki: Beheer - Logboek (registratie en logins).

**Indicatoren**
- Vanaf de beheer-pc gaf HTTPS naar de server een time-out, terwijl DNS goed werkte.
- Direct na het starten van Caddy gaf de wiki `502`.
- vllm-chat stopte met "Expected 1 prompt placeholders".
- controleer-sleutels.sh gaf bij Nedinsco eerst `[FOUT] KLANT ontbreekt`.
- `ss` toont dat alleen Caddy op het LAN-adres luistert (443); de rest op 127.0.0.1.

**Interpretatie**
- **Een time-out zonder weigering wijst op een firewall die stil weggooit.** DNS werkte, dus de naam was goed. De beheer-pc staat in VLAN 10, en daar mocht alleen SSH naar de server. Dat is goed: de regel werkte zoals bedoeld, er ontbrak alleen een regel voor HTTPS.
- **502 direct na het starten van Caddy is normaal.** Caddy draaide, maar de website erachter nog niet.
- **Alleen poort 443 op het LAN-adres is goed.** Docker omzeilt ufw voor gepubliceerde poorten. Daarom is het belangrijk dat geen andere container een poort op het LAN-adres publiceert.
- **De FOUT bij Nedinsco was niet verdacht.** Op de server stond nog een oud voorbeeldbestand. Het script deed wat het moest doen: het ving de fout op voordat de backend startte.

## 6. Problemen en troubleshooting

| Probleem | Oorzaak of onderzoek | Oplossing | Controle |
|---|---|---|---|
| De netwerkkaart (Realtek RTL8125D) werkte niet na de eerste installatie | De kernel van de installatie was te oud voor deze kaart | [invullen] | [invullen] |
| De link tussen SW02 Gi1/0/1 en SW01 Gi1/0/13 stond op `notconnect` | Fysiek probleem met de verbinding | [invullen] | `show interfaces trunk` toont de trunk [invullen] |
| De switches hadden een andere VTP-versie (SW02 v2, SW01 v1) | Bij VTP kan de ene switch de VLAN's van de andere overschrijven | Beide switches op `vtp mode transparent` (stap 2) | `show vtp status` toont transparent [invullen] |
| vllm-chat stopte met "Expected 1 prompt placeholders ... found 0" | De NVFP4-build van RedHatAI is in Hugging Face-formaat. Met `--tokenizer-mode mistral` (zoals op de modelkaart) werkt die niet in vLLM v0.34.0. | `--tokenizer-mode hf` in ai/compose.yaml | vllm-chat en vllm-embed draaien (Application startup complete) |
| `chmod: cannot access 'secrets/*.txt': No such file or directory` | Mijn eigen shell vult `*.txt` in vóór sudo start, maar mag niet in de map `secrets` (700) kijken | `sudo sh -c 'chmod 644 secrets/*.txt'` | `sudo ls -l secrets` toont vier bestanden met `-rw-r--r--` en eigenaar root |
| addit.wiki.internal gaf `ERR_CONNECTION_TIMED_OUT`, terwijl DNS 172.16.60.10 gaf | De beheer-pc staat in VLAN 10; daar mocht alleen SSH naar de server | Policy mgmt-ai-HTTPS-ALLOW: beheer-pc naar ai-server, HTTPS | `Test-NetConnection` vanaf 172.16.10.50 geeft `TcpTestSucceeded : True` |
| De wiki gaf `502` direct na het starten van Caddy | Backend en website draaiden nog niet | Stap 29 en 30 uitgevoerd | De controle in stap 30 toont vijf keer [OK] |
| controleer-sleutels.sh: `[FOUT] KLANT ontbreekt` en een plekhouder in backend.env van Nedinsco | Op de server stond nog het oude backend.env.voorbeeld van Nedinsco | backend.env.voorbeeld opnieuw gemaakt uit dat van Addit (met sed: klantnaam en hostnamen) en backend.env opnieuw gevuld: [scripts/herstel-backend-env-nedinsco.sh](scripts/herstel-backend-env-nedinsco.sh) | Nedinsco draait (stap 32); uitvoer van controleer-sleutels.sh na de oplossing: [invullen] |

## 7. Resultaten

- **Welke kwetsbaarheden heb ik gevonden?** Een pentest is nog niet gedaan; die komt op de Jetson. Bij het inrichten vond ik wel zwakke plekken in de bestaande FortiGate-regels (zie hoofdstuk 8).
- **Welke onderdelen waren kwetsbaar?** De FortiGate: users-mgmt-DENY stond op ACCEPT, Implicit Deny logt niet, en enkele regels hebben als source of destination `all`.
- **Welke gegevens, poorten, services en logs waren relevant?** TCP 443 (Caddy, de enige ingang), TCP 22 (SSH vanaf de beheer-pc), 127.0.0.1:8081/8082/9443, de interne netwerken ai-addit en ai-nedinsco (vLLM), en de logboeken van de containers.
- **Is het eindresultaat bereikt?** Grotendeels. Addit en Nedinsco draaien gescheiden, met HTTPS, een eigen AI-dienst en beheerders met 2FA. Nog niet klaar: back-ups, e-mail, de herstarttest en de eindtest.
- **Met welke test heb ik dat gecontroleerd?** `python -m wiki.beheer controle` (vijf keer [OK]), controleer-sleutels.sh, de scheidingstest tussen de klanten (stap 33), de RAID-test (stap 16), `ufw status`, `Test-NetConnection` en `ss`.

## 8. Securityadvies

| Bevinding | Risico | Prioriteit | Maatregel |
|---|---|---|---|
| Er zijn nog geen back-ups (fase 6 uitgesteld) | Bij een kapotte server, een fout of ransomware zijn alle gegevens weg | Hoog | Fase 6 uitvoeren; tot dan een handmatige dump voor elke wijziging (cookbook, recept 38) |
| users-mgmt-DENY stond op ACCEPT | Gebruikers in VLAN 30 kunnen bij het beheernetwerk (VLAN 10) | Hoog | Action op DENY zetten [invullen: aangepast?] |
| Tailscale mogelijk nog geïnstalleerd | Een weg naar de server buiten de FortiGate om | Midden | Tailscale verwijderen en controleren (stap 15) |
| mgmt-ai-SSH-ALLOW heeft source `all` | Elk apparaat in VLAN 10 kan SSH naar de server proberen | Midden | Source op het object beheer-pc zetten |
| ai-mgmt-DNS-ALLOW had als destination `all` | De server kan elk apparaat in VLAN 10 bereiken op poort 53 | Midden | Destination alleen 172.16.10.10 |
| Implicit Deny logt niet | Geweigerde pogingen zijn niet te zien | Midden | Een eigen DENY-regel met "Log Violation Traffic" aan |
| TPM-ontgrendeling en herstarttest niet bevestigd | Na een herstart of stroomstoring is niet zeker of de server zonder wachtwoord en met alle containers terugkomt | Midden | Stap 11 controleren en de herstarttest (5.15) doen |
| E-mail staat op `log` | Uitnodigingen en meldingen worden niet verstuurd | Laag | Mailserver kiezen, SMTP invullen en 5.11 testen |

## 9. Conclusie en reflectie

**SMART**

| | |
|---|---|
| Specifiek | Een productieomgeving op ai-pc met twee gescheiden klantomgevingen, een eigen AI-dienst en alleen HTTPS van buiten |
| Meetbaar | De controle van de backend geeft vijf keer [OK], controleer-sleutels.sh geeft "Alles in orde", de scheidingstest faalt in beide richtingen, en alleen poort 443 staat open |
| Acceptabel | [invullen] |
| Realistisch | [invullen] |
| Tijdgebonden | [invullen: deadline] |

**STARR**

| | |
|---|---|
| Situatie | BedrijfsWiki draaide op een oude opzet met Ollama en MySQL. Er kwam een nieuwe server met een RTX PRO 4500. |
| Taak | De nieuwe server veilig inrichten, met Addit en Nedinsco strikt gescheiden, en alles documenteren zonder geheimen. |
| Actie | Netwerk en FortiGate ingericht, Ubuntu met RAID 1 en LUKS geïnstalleerd, Docker en vLLM opgezet, de backend herschreven en de website omgebouwd, en beide klantomgevingen gebouwd en getest (stap 1 tot en met 35). Fase 2 deed Jan Brouwers. |
| Resultaat | Addit en Nedinsco draaien met HTTPS, AI-chat en beheerders met 2FA. Back-ups, e-mail en de eindtest volgen nog. |
| Reflectie | [invullen] |

## 10. Bijlagen

| Map of bestand | Inhoud |
|---|---|
| [README.md](../../README.md) | Uitleg over de repository |
| [INFO](../INFO) | Projecttitel, klanten, studenten en datum |
| [Cookbook.md](Cookbook.md) | Dit document |
| [../FIB.md](../FIB.md) | Functionele informatie behoefte, met per eis het bewijs |
| [../TechnischOntwerp.md](../TechnischOntwerp.md) | Technisch ontwerp met de onderbouwing van de keuzes |
| [../Testrapport.md](../Testrapport.md) | Testplan en testresultaten met screenshots |
| [../Portfolio.md](../Portfolio.md) | Koppeling van het portfolio P2-K2 aan de bewijzen |
| [../pentest-jetson/Cookbook.md](../pentest-jetson/Cookbook.md) | Cookbook van de pentestomgeving op de Jetson |
| [README.md](README.md) | Uitleg van deze map |
| [screenshots/](screenshots/) | Schermafbeeldingen 01 tot en met 41, genummerd in de volgorde van de stappen. Bij "[screenshot maken]" moet ik de schermafbeelding nog maken. |
| [configs/BedrijfsWiki-installatie/](configs/BedrijfsWiki-installatie/) | Compose-bestanden van ai, proxy, addit, nedinsco en portainer, de Caddyfile, de voorbeeldinstellingen (`*.env.voorbeeld`, zonder geheimen), de initdb-scripts, de beheerscripts (controleer-sleutels.sh, bedrijfswiki-start) en de back-upbestanden voor fase 6 |
| [configs/switches/](configs/switches/) | Volledige configuratie van SW02 en SW01 (stap 2) |
| [scripts/koppel-sleutels.sh](scripts/koppel-sleutels.sh) | Sleutels maken en koppelen per klant (stap 26 en 32) |
| [scripts/herstel-backend-env-nedinsco.sh](scripts/herstel-backend-env-nedinsco.sh) | Oplossing voor de fout bij Nedinsco (hoofdstuk 6) |
| [scripts/scheidingstest-klanten.sh](scripts/scheidingstest-klanten.sh) | Scheidingstest tussen Addit en Nedinsco (stap 33) |
| [results/controleer-sleutels-addit.txt](results/controleer-sleutels-addit.txt) | Uitvoer van controleer-sleutels.sh bij Addit, 1 december (stap 26) |
| [results/controleer-sleutels-nedinsco-fout.txt](results/controleer-sleutels-nedinsco-fout.txt) | Uitvoer met de fout bij Nedinsco, 2 december (stap 32) |
| [results/tabellen-addit.txt](results/tabellen-addit.txt) | De tabellen in de schema's inhoud en beheer (stap 29) |
| [results/controle-addit.txt](results/controle-addit.txt) | `compose ps`, logboeken en de controle van de backend (stap 30) |
| [results/test-netconnection-https.txt](results/test-netconnection-https.txt) | HTTPS vanaf de beheer-pc na mgmt-ai-HTTPS-ALLOW (stap 31) |
| scanresultaten/ | Niet van toepassing: er is nog geen scan gedaan. De poortscan van stap 22 en de pentest op de Jetson volgen; de uitvoer komt dan in deze map. |
| logs/ | Niet van toepassing als aparte map: de logregels die ik gebruik staan in results/. Het logboek van de FortiGate: [invullen]. |
| packetcaptures/ | Niet van toepassing: ik heb geen netwerkverkeer opgenomen. |
| diagrammen/ | Niet van toepassing als aparte map: het netwerkschema staat in hoofdstuk 2. |
| verwijzingen/ | Niet van toepassing als aparte map. De bronnen zijn: het installatiehandboek versie 2 (1 december 2026), het cookbook met 44 recepten en het versiebeheer van BedrijfsWiki. Dat zijn Word-bestanden; die staan niet in Git. De gebruikte images komen van Docker Hub: vllm/vllm-openai, caddy, postgres, qdrant/qdrant en portainer/portainer-ce. |
