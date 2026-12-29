// The recruitment process, one row per step. `lane` is an index into LANES.
// `end` marks where an applicant leaves the process; `from` draws a dashed branch to it.
export const LANES = [
  ['Applicant'],
  ['Secretariat, HR Chief', 'or Admin'],
  ['HRMPSB members'],
  ['Investigator'],
  ['Appointing', 'Authority'],
]

export const STEPS = [
  { row: 0, lane: 1, text: ['Publish the vacancy'] },
  { row: 1, lane: 0, text: ['Submit an', 'application'] },
  { row: 2, lane: 1, text: ['Pre-Assessment:', 'check requirements'] },
  { row: 3, lane: 1, text: ['QS: evaluate first'] },
  { row: 3, lane: 2, text: ['QS: each member', 'evaluates'] },
  { row: 4, lane: 1, text: ['Lock QS'] },
  { row: 4, lane: 0, end: true, text: ['Not qualified:', 'stops here'] },
  { row: 5, lane: 1, text: ['Schedule the exams', 'and notify'] },
  { row: 6, lane: 0, text: ['Take the', 'written exams'] },
  { row: 7, lane: 2, text: ['Encode TWE scores', '(70% to pass)'] },
  { row: 7, lane: 0, end: true, text: ['Below 70%:', 'no interview'] },
  { row: 8, lane: 2, text: ['Rate the CBWE'] },
  { row: 9, lane: 1, text: ['Lock CBWE,', 'schedule the BEI'] },
  { row: 10, lane: 2, text: ['Interview and', 'rate the BEI'] },
  { row: 11, lane: 1, text: ['Lock BEI,', 'encode the EOPT'] },
  { row: 12, lane: 1, text: ['Email the', 'investigator a link'] },
  { row: 12, lane: 3, text: ['Submit the', 'background report'] },
  { row: 13, lane: 1, text: ['Lock background,', 'unmask names'] },
  { row: 14, lane: 2, text: ['Deliberate: endorse', 'and rank'] },
  { row: 15, lane: 1, text: ['Lock deliberation,', 'make the CAR'] },
  { row: 15, lane: 4, text: ['Appoint one', 'applicant (final)'] },
  { row: 16, lane: 1, text: ['Print and sign', 'the CS Forms'] },
]

const LANE_W = 152
const BOX_W = 132
const BOX_H = 42
const ROW_H = 68
const HEAD_H = 44
export const WIDTH = LANE_W * LANES.length
export const HEIGHT = HEAD_H + 16 + ROW_H * 17

const box = (s) => {
  const x = s.lane * LANE_W + (LANE_W - BOX_W) / 2
  const y = HEAD_H + 16 + s.row * ROW_H
  return { ...s, x, y, w: BOX_W, h: BOX_H, cx: x + BOX_W / 2, cy: y + BOX_H / 2 }
}

export const BOXES = STEPS.map(box)

function connect(a, b) {
  if (a.row === b.row) {
    return a.cx < b.cx ? `M${a.x + a.w} ${a.cy}H${b.x - 3}` : `M${a.x} ${a.cy}H${b.x + b.w + 3}`
  }
  if (a.lane === b.lane) return `M${a.cx} ${a.y + a.h}V${b.y - 3}`
  const mid = (a.y + a.h + b.y) / 2
  return `M${a.cx} ${a.y + a.h}V${mid}H${b.cx}V${b.y - 3}`
}

const main = BOXES.filter(b => !b.end)
export const LINES = [
  ...main.slice(1).map((b, i) => ({ d: connect(main[i], b), end: false })),
  ...BOXES.filter(b => b.end).map(b => ({ d: connect(main.find(m => m.row === b.row), b), end: true })),
]
