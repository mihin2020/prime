/** Pays, indicatifs téléphoniques et drapeaux (public/images/flags, paquet flag-icons, licence MIT). */
const raw = [
    'BF226 BJ229 CI225 ML223 NE227 SN221 TG228 GN224 GW245 GH233 NG234 CM237 TD235 CF236',
    'CG242 CD243 GA241 GQ240 MR222 CV238 GM220 SL232 LR231 MA212 DZ213 TN216 LY218 EG20',
    'SD249 SS211 ET251 ER291 DJ253 SO252 KE254 UG256 TZ255 RW250 BI257 MG261 KM269 MU230',
    'SC248 AO244 ZM260 ZW263 MW265 MZ258 BW267 NA264 ZA27 LS266 SZ268 ST239 FR33 BE32',
    'CH41 LU352 MC377 CA1 US1 GB44 IE353 DE49 AT43 NL31 ES34 PT351 IT39 VA39',
    'SM378 MT356 AD376 GR30 CY357 TR90 DK45 SE46 NO47 FI358 IS354 EE372 LV371 LT370',
    'PL48 CZ420 SK421 HU36 RO40 BG359 MD373 UA380 BY375 RU7 HR385 SI386 RS381 BA387',
    'ME382 MK389 AL355 XK383 LI423 GI350 HT509 DO1 CU53 JM1 TT1 BB1 BS1 GP590',
    'MQ596 GF594 RE262 YT262 PF689 NC687 PM508 WF681 MX52 GT502 BZ501 SV503 HN504 NI505',
    'CR506 PA507 CO57 VE58 GY592 SR597 EC593 PE51 BO591 BR55 PY595 UY598 AR54 CL56',
    'IL972 PS970 LB961 SY963 JO962 IQ964 IR98 KW965 SA966 YE967 OM968 AE971 QA974 BH973',
    'GE995 AM374 AZ994 KZ7 UZ998 TM993 KG996 TJ992 AF93 PK92 IN91 BD880 LK94 NP977',
    'BT975 MV960 MM95 TH66 LA856 KH855 VN84 MY60 SG65 ID62 BN673 PH63 TL670 CN86',
    'HK852 MO853 TW886 KR82 KP850 JP81 MN976 AU61 NZ64 FJ679 PG675 SB677 VU678 WS685',
    'TO676 KI686 TV688 NR674 MH692 FM691 PW680',
].join(' ');

export interface Country {
    code: string;
    dial: string;
    name: string;
}

/** Pays proposés en tête de liste : Burkina Faso et voisins francophones. */
const FIRST = ['BF', 'CI', 'ML', 'NE', 'BJ', 'TG', 'SN', 'GN', 'GH', 'CM', 'FR'];

export function countries(locale = 'fr'): Country[] {
    const names = new Intl.DisplayNames([locale], { type: 'region' });
    const all = raw.split(' ').map((c) => ({ code: c.slice(0, 2), dial: c.slice(2), name: names.of(c.slice(0, 2)) ?? c.slice(0, 2) }));
    const rank = (c: Country) => (FIRST.includes(c.code) ? FIRST.indexOf(c.code) : FIRST.length);
    return all.sort((a, b) => rank(a) - rank(b) || a.name.localeCompare(b.name, locale));
}

export const flagUrl = (code: string) => `/images/flags/${code.toLowerCase()}.svg`;

/** Sépare « +226 70 00 00 00 » en pays et numéro national. */
export function splitPhone(value: string, list: Country[], fallback: string): { code: string; national: string } {
    const digits = value.replace(/[^\d+]/g, '');
    if (!digits.startsWith('+')) return { code: fallback, national: value.trim() };
    const preferred = list.find((c) => c.code === fallback && digits.startsWith(`+${c.dial}`));
    const match = preferred ?? [...list].sort((a, b) => b.dial.length - a.dial.length).find((c) => digits.startsWith(`+${c.dial}`));
    if (!match) return { code: fallback, national: value.trim() };
    return { code: match.code, national: value.trim().replace(new RegExp(`^\\+\\s*${match.dial.split('').join('\\s*')}\\s*`), '') };
}
