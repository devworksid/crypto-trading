// Only what the app uses, so the lazily loaded chunk stays tree-shaken.
// (A dynamic import of "lightweight-charts" itself pulls in the whole module
// namespace: measured +31 KB versus these three named exports.)
export { createChart, CandlestickSeries, LineSeries } from "lightweight-charts";
