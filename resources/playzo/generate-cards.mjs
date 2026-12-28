// Rebuild the illustrated cover set with node resources/playzo/generate-cards.mjs.
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
const json = file => JSON.parse(readFileSync(file, 'utf8'));
const root = 'assets/playzo/cards';
mkdirSync(root, {recursive:true});
const palette = [
 ['4627ad','da65fe','ffe15b'], ['035d83','24d7cf','ff8f89'], ['853478','ff707d','ffef8b'],
 ['2935ae','557fff','b6ff61'], ['0c7983','a7ed59','7ad8ff'], ['cd354e','ffaf37','bcff81'],
 ['2f2589','ba47ff','51eada'], ['361185','ef4086','53fce2'], ['035ca5','2eecff','ffbd68']
];
const icons = {
 twins:'M-40 -25H-5V24H-40ZM12 -35H44V16H12Z',
 maze:'M-43 36V-38H39V0H-8V36H42M-19 -38V-14',
 glow:'M0 -47V-26M-17 -36A40 40 0 1 0 17 -36',
 wire:'M-44 0H-20V-30H20V27H40M-34 -11L-45 0L-34 11',
 basket:'M-43 -12H43L30 32H-30ZM-22 -12L0 -40L22 -12',
 order:'M-42 30V15M-15 30V-5M12 30V-20M39 30V-36',
 pulse:'M-46 1H-27L-14 -32L7 37L20 1H44',
 lanes:'M-44 37L-26 -39M44 37L26 -39M0 -35V-17M0 5V30',
 spark:'M0 -45L14 -16L45 -9L23 13L27 41L0 27L-28 41L-24 13L-45 -9L-14 -16Z',
 mirror:'M0 -45V45M-19 -31L-45 20H-19ZM19 -31L45 20H19Z',
 trail:'M-42 33V-27H0V33H39V-27M28 -16L39 -27L49 -16',
 reflex:'M-36 4A36 36 0 1 0 36 4A36 36 0 1 0 -36 4M-13 -47H13M0 3L16 -14',
 catcher:'M-40 -18L-24 -38H24L40 -18L0 19ZM-40 -18H40M-33 36H33',
 slide:'M-38 -38H-8V-8H-38ZM8 -38H38V-8H8ZM-38 8H-8V38H-38Z',
 vault:'M-34 -4H34V36H-34ZM-22 -4V-20A22 22 0 0 1 22 -20V-4M0 12V21',
 slices:'M0 -42A42 42 0 1 0 42 0H0ZM15 -41L41 -15H15Z',
 balance:'M0 -35V35M-36 -23H36M-25 35H25M-36 -23L-49 11H-20ZM36 -23L20 11H49Z',
 shapes:'M-41 -14A17 17 0 1 0 -7 -14A17 17 0 1 0 -41 -14M13 -31H43V-2H13ZM-14 35L6 9L24 35Z',
 cups:'M-34 26L-22 -34H22L34 26ZM-44 37H44M-8 -15H8',
 words:'M-45 31L-22 -32L0 31M-37 9H-8M14 -30H30Q53 -8 26 0Q53 9 30 31H14Z',
 quiz:'M-32 -19 C-27 -63 35 -63 35 -20 C35 8 0 0 0 23 M0 52v1',
 logic:'M-39 -1 L-10 28 L43 -32',
 math:'M-43 0H43 M0 -43V43',
 pattern:'M-43 -10L-21 -32L1 -10 M-21 -31V30 M11 13L30 32L49 13 M30 -25V31',
 memory:'M-33 -39H-13V-19H-33Z M13 -39H33V-19H13Z M-33 11H-13V31H-33Z M13 11H33V31H13Z',
 odd:'M-51 0 Q0 -69 51 0 Q0 69 -51 0Z M-6 0a6 6 0 1 0 12 0a6 6 0 1 0 -12 0',
 ink:'M0 -47Q-65 30 0 44Q65 30 0 -47Z M-13 15L-9 22',
 racing:'M-48 25L-45 -2L-28 -31H28L45 -2L48 25Z M-45 -2H45 M-30 24V36 M30 24V36',
 sports:'M0 -44A44 44 0 1 0 0 44A44 44 0 1 0 0 -44 M-29 -30Q-16 13 31 29 M28 -32Q-15 -16 -31 31',
 puzzle:'M-36 -34H-7C-21 -60 21 -60 7 -34H37V-5C10 -20 10 24 37 10V39H-36Z',
 strategy:'M-39 23L-47 -24L-21 -6L0 -38L21 -6L47 -24L39 23Z M-29 43H29',
 physics:'M-42 19L0 -4L42 19L0 42Z M-42 -20L0 -43L42 -20L0 3Z',
 arcade:'M4 -43L-32 6H-2L-6 43L34 -9H4Z',
 space:'M-34 8Q-4 -45 43 -40Q46 5 -5 36Z M-30 29L-45 44 M11 -9L12 -10',
 aim:'M0 -34A34 34 0 1 0 0 34A34 34 0 1 0 0 -34M0 -50V-21M0 50V21M-50 0H-21M50 0H21',
 play:'M-27 -41L41 0L-27 41Z',
 blocks:'M-39 29H39M-28 0H28M-12 -29H12',
 ball:'M0 -39A39 39 0 1 0 0 39A39 39 0 1 0 0 -39M-27 -28L-5 -5L-27 28M27 -28L5 -5L27 28'
};
const games = Object.entries(json('assets/playzo/originals/games.json')).map(([slug,game])=>({slug,...game}));
games.push(...json('resources/playzo/embeds.json'));
games.forEach((game,index)=>{
 const i=game.color ? index : index - games.filter(item=>item.color).length + 7;
 const [bg,light,accent] = game.color ? [game.color,game.end,['fef070','93ffe0','ffd763','96ebff','eeff89','ff9c7b','98eeff'][i%7]] : palette[(i*7)%palette.length];
 const type=game.color?game.slug:({
   arcade:['arcade','space','aim','play','blocks'],puzzle:['puzzle','memory','quiz','blocks','math'],
   racing:['racing','space','racing'],physics:['ball','physics','blocks'],sports:['sports','aim','ball'],strategy:['strategy','logic']
 })[game.category][i%({arcade:5,puzzle:5,racing:3,physics:3,sports:3,strategy:2})[game.category]];
 const turn=(i%2?1:-1)*(7+i%9);
 const stars = Array.from({length:26},(_,n)=>{
   const x = (n*137+i*49)%578+12, y=(n*n*27+i*71)%812+30;
   return n%3 ? '<circle cx="'+x+'" cy="'+y+'" r="'+(1+n%5)+'" fill="#ffffff" opacity=".54"/>' :
    '<path transform="translate('+x+' '+y+') scale('+(.45+n%4*.28)+')" d="M0-20Q1 0 17 0Q1 1 0 20Q-1 0 -17 0Q-1 -1 0 -20" fill="#ffffff"/>';
 }).join('');
 const rays = Array.from({length:15},(_,n)=>'<path transform="rotate('+(24*n+i)+' 300 345)" d="M300 345L240 -340H355Z" fill="#fff" opacity=".045"/>').join('');
 const eyes = i%3===1?'<path d="M-75 51L-45 65L-75 79" fill="none" stroke="#241447" stroke-width="15" stroke-linecap="round" stroke-linejoin="round"/>':'<ellipse cx="-59" cy="60" rx="17" ry="26" fill="#221341"/><circle cx="-53" cy="51" r="6" fill="white"/>';
 const radius=[68,140,100,85,52][i%5];
 const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 900" width="600" height="900">
 <defs>
 <radialGradient id="sky" cx=".52" cy=".37" r=".67"><stop stop-color="#${light}"/><stop offset=".63" stop-color="#${bg}"/><stop offset="1" stop-color="#190e43"/></radialGradient>
 <linearGradient id="shell" x1="0" y1="0" x2=".35" y2="1"><stop stop-color="#fff"/><stop offset=".25" stop-color="#${accent}"/><stop offset=".72" stop-color="#${accent}"/><stop offset="1" stop-color="#${light}"/></linearGradient>
 </defs>
 <rect width="600" height="900" fill="url(#sky)"/>${rays}${stars}
 <g fill="none" stroke-width="5" transform="rotate(${turn*2} 290 360)">
 <ellipse cx="290" cy="358" rx="365" ry="105" stroke="#${accent}" opacity=".7"/><ellipse cx="290" cy="358" rx="368" ry="125" stroke="white" opacity=".48"/>
 </g>
 <circle cx="${i%2 ? 555:45}" cy="168" r="57" fill="url(#shell)"/><circle cx="${i%2?100:500}" cy="563" r="31" fill="url(#shell)"/>
 <g transform="translate(300 335) rotate(${turn})">
 <rect x="-159" y="-124" width="336" height="327" rx="${radius}" fill="#21104b" opacity=".43"/>
 <rect x="-168" y="-140" width="336" height="314" rx="${radius}" fill="#${bg}" stroke="#${light}" stroke-width="9"/>
 <rect x="-168" y="-165" width="336" height="316" rx="${radius}" fill="url(#shell)" stroke="white" stroke-opacity=".66" stroke-width="5"/>
 <circle cy="-53" r="84" fill="#251246" opacity=".24"/><circle cy="-59" r="82" fill="#28134b"/>
 <path transform="translate(0 -59)" d="${icons[type]}" stroke="#fff" stroke-linecap="round" stroke-linejoin="round" fill="none" stroke-width="14"/>
 ${eyes}<ellipse cx="59" cy="60" rx="17" ry="26" fill="#221341"/><circle cx="65" cy="51" r="6" fill="white"/>
 <path d="M-23 76Q0 88 23 76Q15 130 -16 102Z" fill="#321537"/><path d="M-14 99Q-7 90 13 99Q0 117 -14 99" fill="#ff6381"/>
 <ellipse cx="-96" cy="87" rx="20" ry="10" fill="#ff678b" opacity=".7"/><ellipse cx="96" cy="87" rx="20" ry="10" fill="#ff678b" opacity=".7"/>
 </g></svg>`;
 writeFileSync(root+'/'+game.slug+'.svg',svg);
});
