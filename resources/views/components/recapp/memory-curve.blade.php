{{-- Days 3, 10, 24 and 54: the real intervals of SpacedRetrievalService (+3, +7, +14, +30). The shape of the curve is indicative. --}}
<svg viewBox="0 24 460 222" role="img" aria-label="Senza ripassi in due settimane resta poco. Con un ripasso dopo 3, 7, 14 e 30 giorni il ricordo cala ogni volta più lentamente." {{ $attributes->class('recapp-curve block w-full') }}>
    <path class="kept" d="M35.6 119.7V38C52.4 70.9 69.2 93.5 86 110.9V38C119.6 65.8 153.2 86.3 186.8 102.5V38C258.8 63 330.8 82 402.8 97.4V38C417.2 40.2 431.6 42.4 446 44.5V192.9C260 192.9 170 192.6 143.6 191.2 119.6 189.7 95.6 189.4 71.6 171.9 59.6 163.2 47.6 150.2 35.6 119.7Z" />
    <path class="axis" d="M14 214H446M35.6 214V38M86 214V38M186.8 214V38M402.8 214V38" />
    <path class="without" d="M14 38C21.2 76.7 28.4 101.4 35.6 119.7 47.6 150.2 59.6 163.2 71.6 171.9 95.6 189.4 119.6 189.7 143.6 191.2 170 192.6 260 192.9 446 192.9" />
    <path class="with" pathLength="1" d="M14 38C21.2 76.7 28.4 101.4 35.6 119.7V38C52.4 70.9 69.2 93.5 86 110.9V38C119.6 65.8 153.2 86.3 186.8 102.5V38C258.8 63 330.8 82 402.8 97.4V38C417.2 40.2 431.6 42.4 446 44.5" />
    <circle cx="35.6" cy="38" r="5.5" /><circle cx="86" cy="38" r="5.5" /><circle cx="186.8" cy="38" r="5.5" /><circle cx="402.8" cy="38" r="5.5" />
    <text x="276" y="52" class="strong">con i ripassi</text>
    <text x="292" y="182">senza</text>
    <text x="35.6" y="238" text-anchor="middle">3</text>
    <text x="86" y="238" text-anchor="middle">10</text>
    <text x="186.8" y="238" text-anchor="middle">24</text>
    <text x="446" y="238" text-anchor="end">54 giorni</text>
</svg>
