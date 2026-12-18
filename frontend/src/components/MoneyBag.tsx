/** Bolsa de dinero de vidrio neón sobre un pedestal de luz (ilustración del panel). */
export function MoneyBag() {
  return (
    <svg viewBox="0 0 320 300" aria-hidden="true">
      <defs>
        <radialGradient id="mbGlass" cx="45%" cy="40%" r="65%">
          <stop offset="0" stopColor="#7ff8ff" stopOpacity="0.55" />
          <stop offset="0.45" stopColor="#00f0ff" stopOpacity="0.18" />
          <stop offset="1" stopColor="#0a0b10" stopOpacity="0.05" />
        </radialGradient>
        <linearGradient id="mbStroke" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0" stopColor="#9ffcff" />
          <stop offset="0.6" stopColor="#00f0ff" />
          <stop offset="1" stopColor="#ff2bd6" />
        </linearGradient>
        <linearGradient id="mbBeam" x1="0" y1="1" x2="0" y2="0">
          <stop offset="0" stopColor="#00f0ff" stopOpacity="0.55" />
          <stop offset="1" stopColor="#00f0ff" stopOpacity="0" />
        </linearGradient>
        <radialGradient id="mbFloor" cx="50%" cy="50%" r="50%">
          <stop offset="0" stopColor="#c6fdff" />
          <stop offset="0.35" stopColor="#00f0ff" stopOpacity="0.85" />
          <stop offset="1" stopColor="#00f0ff" stopOpacity="0" />
        </radialGradient>
        <radialGradient id="mbCoin" cx="35%" cy="30%" r="70%">
          <stop offset="0" stopColor="#ffd6f6" />
          <stop offset="0.5" stopColor="#ff2bd6" />
          <stop offset="1" stopColor="#5a0a4c" />
        </radialGradient>
        <filter id="mbGlow" x="-40%" y="-40%" width="180%" height="180%">
          <feGaussianBlur stdDeviation="5" result="b" />
          <feMerge><feMergeNode in="b" /><feMergeNode in="SourceGraphic" /></feMerge>
        </filter>
      </defs>
      <path d="M95 268 L118 120 L202 120 L225 268 Z" fill="url(#mbBeam)" opacity="0.5" />
      <ellipse cx="160" cy="268" rx="96" ry="16" fill="url(#mbFloor)" />
      <ellipse cx="160" cy="268" rx="70" ry="9" fill="none" stroke="#c6fdff" strokeOpacity="0.8" strokeWidth="1.5" />
      <g filter="url(#mbGlow)">
        <path d="M118 112 C 72 140 56 200 76 232 C 92 260 228 260 244 232 C 264 200 248 140 202 112 Z" fill="url(#mbGlass)" stroke="url(#mbStroke)" strokeWidth="3" />
        <path d="M120 112 C 132 100 188 100 200 112" fill="none" stroke="url(#mbStroke)" strokeWidth="4" strokeLinecap="round" />
        <path d="M128 104 C 108 74 128 56 142 80 C 146 60 174 60 178 80 C 192 56 214 74 192 104" fill="rgba(0,240,255,0.12)" stroke="url(#mbStroke)" strokeWidth="3" strokeLinejoin="round" />
        <text x="160" y="212" textAnchor="middle" fontFamily="Orbitron, sans-serif" fontWeight="800" fontSize="86" fill="rgba(0,240,255,0.15)" stroke="#9ffcff" strokeWidth="3">$</text>
      </g>
      <g stroke="#ff2bd6" strokeOpacity="0.35" strokeWidth="1" fill="none">
        <path d="M100 160 L140 132 L180 170 L222 140" />
        <path d="M86 210 L130 186 L176 222 L232 196" />
        <path d="M140 132 L130 186 M180 170 L176 222 M222 140 L232 196" />
      </g>
      <g filter="url(#mbGlow)">
        <ellipse cx="262" cy="110" rx="17" ry="17" fill="url(#mbCoin)" />
        <ellipse cx="58" cy="150" rx="11" ry="11" fill="url(#mbCoin)" opacity="0.85" />
        <ellipse cx="270" cy="200" rx="8" ry="8" fill="#e8ff3a" opacity="0.9" />
      </g>
    </svg>
  );
}
