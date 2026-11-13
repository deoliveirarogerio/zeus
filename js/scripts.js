tailwind.config = { theme: { extend: {
  fontFamily: { sans: ['Inter','system-ui','sans-serif'], mono: ['Roboto Mono','monospace'] },
  colors: {
    primary:  { DEFAULT:'#0B5C94', dark:'#0A4D7D', light:'#1A7CC4', c:'#D0E6FF', onc:'#001D34' },
    navy:     { DEFAULT:'#060F1A', 2:'#0D1E2E', 3:'#112233' },
    circuit:  { DEFAULT:'#00796B', c:'#B2F0E4' },
    surface:  { DEFAULT:'#F4F7FA', c1:'#EDF2F6', c2:'#E3EAF0' },
    outline:  '#C3CCD3',
    led:      '#38BDF8',
    amber:    '#F59E0B',
  },
  boxShadow: {
    e1:'0 1px 2px rgba(0,0,0,.3),0 1px 3px 1px rgba(0,0,0,.15)',
    e2:'0 1px 2px rgba(0,0,0,.3),0 2px 6px 2px rgba(0,0,0,.15)',
    e3:'0 4px 8px 3px rgba(0,0,0,.15),0 1px 3px rgba(0,0,0,.3)',
    glow:'0 0 30px rgba(56,189,248,.4)',
    'glow-lg':'0 0 60px rgba(56,189,248,.3)',
  },
  animation: {
    'float':'float 6s ease-in-out infinite',
    'pulse-led':'pulseLed 2s ease-in-out infinite',
    'scan':'scan 3s linear infinite',
    'blink':'blink 1.4s steps(2,jump-none) infinite',
    'drift':'drift 20s ease-in-out infinite',
  },
  keyframes: {
    float:{'0%,100%':{transform:'translateY(0)'},'50%':{transform:'translateY(-14px)'}},
    pulseLed:{'0%,100%':{opacity:'1',textShadow:'0 0 12px #38BDF8,0 0 28px rgba(56,189,248,.6)'},'50%':{opacity:'.6',textShadow:'0 0 4px #38BDF8'}},
    scan:{'0%':{top:'-10%'},'100%':{top:'110%'}},
    blink:{'0%,100%':{opacity:'1'},'50%':{opacity:'.25'}},
    drift:{'0%,100%':{transform:'translate(0,0) scale(1)'},'33%':{transform:'translate(20px,-15px) scale(1.03)'},'66%':{transform:'translate(-15px,10px) scale(.97)'}},
  }
}}}