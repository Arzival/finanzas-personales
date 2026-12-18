import type { SVGProps } from "react";

const base: SVGProps<SVGSVGElement> = { viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", strokeWidth: 1.8, strokeLinecap: "round", strokeLinejoin: "round" };

export const Icon = {
  grid: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><rect x="3" y="3" width="7" height="7" rx="1.5" /><rect x="14" y="3" width="7" height="7" rx="1.5" /><rect x="3" y="14" width="7" height="7" rx="1.5" /><rect x="14" y="14" width="7" height="7" rx="1.5" /></svg>),
  list: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="M8 6h13M8 12h13M8 18h13" /><circle cx="4" cy="6" r="1" /><circle cx="4" cy="12" r="1" /><circle cx="4" cy="18" r="1" /></svg>),
  target: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><circle cx="12" cy="12" r="9" /><circle cx="12" cy="12" r="5" /><circle cx="12" cy="12" r="1" /></svg>),
  wallet: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="M3 7a2 2 0 0 1 2-2h13a1 1 0 0 1 1 1v2" /><path d="M3 7v10a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-7a1 1 0 0 0-1-1H5a2 2 0 0 1-2-2Z" /><circle cx="16.5" cy="14.5" r="1.2" fill="currentColor" /></svg>),
  repeat: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="M17 2l4 4-4 4" /><path d="M3 11V9a4 4 0 0 1 4-4h14" /><path d="M7 22l-4-4 4-4" /><path d="M21 13v2a4 4 0 0 1-4 4H3" /></svg>),
  tag: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="M20 12l-8 8-9-9V3h8l9 9Z" /><circle cx="7.5" cy="7.5" r="1.3" fill="currentColor" /></svg>),
  send: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="M21 3L10 14" /><path d="M21 3l-7 18-4-7-7-4Z" /></svg>),
  search: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>),
  refresh: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="M20 11A8 8 0 0 0 5.5 6.5L4 8" /><path d="M4 4v4h4" /><path d="M4 13a8 8 0 0 0 14.5 4.5L20 16" /><path d="M20 20v-4h-4" /></svg>),
  plus: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="M12 5v14M5 12h14" /></svg>),
  edit: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="M12 20h9" /><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" /></svg>),
  trash: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="M3 6h18" /><path d="M8 6V4h8v2" /><path d="M19 6l-1 14H6L5 6" /><path d="M10 11v6M14 11v6" /></svg>),
  arrow: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="M5 12h14" /><path d="m13 6 6 6-6 6" /></svg>),
  bell: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" /><path d="M10 21h4" /></svg>),
  menu: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="M4 6h16M4 12h16M4 18h16" /></svg>),
  bolt: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="M13 2 4 14h6l-1 8 9-12h-6l1-8Z" /></svg>),
  piggy: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="M5 11a7 7 0 0 1 7-5h3a5 5 0 0 1 5 5v2a4 4 0 0 1-2 3.5V19h-3v-1h-5v1H7v-2.5A5 5 0 0 1 5 13Z" /><path d="M2 11h3" /><circle cx="16" cy="11" r="0.8" fill="currentColor" /></svg>),
  card: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><rect x="2" y="5" width="20" height="14" rx="2.5" /><path d="M2 10h20" /><path d="M6 15h4" /></svg>),
  play: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="M6 4l14 8-14 8Z" /></svg>),
  check: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="m5 12 5 5L20 7" /></svg>),
  x: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="M6 6l12 12M18 6 6 18" /></svg>),
  pie: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="M21 12A9 9 0 1 1 12 3v9Z" /><path d="M15 3.5A9 9 0 0 1 20.5 9H15Z" /></svg>),
  down: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="M12 4v14" /><path d="m6 12 6 6 6-6" /></svg>),
  up: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="M12 20V6" /><path d="m6 12 6-6 6 6" /></svg>),
  home: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><path d="M3 11 12 4l9 7" /><path d="M5 10v10h14V10" /><path d="M10 20v-5h4v5" /></svg>),
  more: (p: SVGProps<SVGSVGElement> = {}) => (<svg {...base} {...p}><circle cx="5" cy="12" r="1.4" fill="currentColor" /><circle cx="12" cy="12" r="1.4" fill="currentColor" /><circle cx="19" cy="12" r="1.4" fill="currentColor" /></svg>),
};
