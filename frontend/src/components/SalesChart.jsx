import { useState } from 'react';
import { formatINR } from '../utils/format';

/**
 * Lightweight, zero-dependency responsive SVG bar chart with hover tooltips.
 * Supports single series (sales) and comparison series (current vs previous year).
 */
export default function SalesChart({
  data = [],
  valueKey = 'total',
  compareKey = null,
  labelKey = 'label',
  primaryLabel = 'Sales',
  compareLabel = 'Previous',
  primaryColor = '#2563eb',
  compareColor = '#94a3b8',
  height = 240,
}) {
  const [hovered, setHovered] = useState(null);

  if (!data || data.length === 0) {
    return <div className="text-center text-secondary py-5 small">No chart data for this period.</div>;
  }

  const values = data.flatMap((d) =>
    compareKey ? [Number(d[valueKey] || 0), Number(d[compareKey] || 0)] : [Number(d[valueKey] || 0)]
  );
  const maxVal = Math.max(...values, 100);
  const width = 760;
  const padLeft = 64;
  const padRight = 16;
  const padTop = 18;
  const padBottom = 34;
  const plotW = width - padLeft - padRight;
  const plotH = height - padTop - padBottom;
  const groupW = plotW / data.length;
  const barW = compareKey ? Math.max(4, groupW * 0.34) : Math.max(6, Math.min(34, groupW * 0.62));

  const ticks = [0, 0.25, 0.5, 0.75, 1];
  const shortMoney = (val) => {
    if (val >= 100000) return `₹${(val / 100000).toFixed(1)}L`;
    if (val >= 1000) return `₹${(val / 1000).toFixed(1)}k`;
    return `₹${Math.round(val)}`;
  };

  return (
    <div className="position-relative w-100">
      {compareKey && (
        <div className="d-flex gap-3 small mb-2 justify-content-end">
          <span className="d-flex align-items-center gap-1">
            <span className="chart-dot" style={{ background: primaryColor }} /> {primaryLabel}
          </span>
          <span className="d-flex align-items-center gap-1">
            <span className="chart-dot" style={{ background: compareColor }} /> {compareLabel}
          </span>
        </div>
      )}

      <svg viewBox={`0 0 ${width} ${height}`} className="w-100 d-block" style={{ maxHeight: height }}>
        {ticks.map((t) => {
          const y = padTop + plotH - t * plotH;
          return (
            <g key={t}>
              <line x1={padLeft} y1={y} x2={width - padRight} y2={y} stroke="#e2e8f0" strokeDasharray={t === 0 ? '' : '3 3'} />
              <text x={padLeft - 8} y={y + 4} textAnchor="end" fontSize="11" fill="#64748b">
                {shortMoney(maxVal * t)}
              </text>
            </g>
          );
        })}

        {data.map((d, idx) => {
          const primaryVal = Number(d[valueKey] || 0);
          const compareVal = compareKey ? Number(d[compareKey] || 0) : 0;
          const pH = Math.max(0, (primaryVal / maxVal) * plotH);
          const cH = Math.max(0, (compareVal / maxVal) * plotH);
          const center = padLeft + idx * groupW + groupW / 2;

          return (
            <g
              key={d[labelKey] || idx}
              onMouseEnter={() => setHovered({ idx, item: d })}
              onMouseLeave={() => setHovered(null)}
              style={{ cursor: 'pointer' }}
            >
              <rect x={padLeft + idx * groupW} y={padTop} width={groupW} height={plotH} fill={hovered?.idx === idx ? 'rgba(37,99,235,0.06)' : 'transparent'} />
              {compareKey ? (
                <>
                  <rect x={center - barW - 1} y={padTop + plotH - pH} width={barW} height={pH} rx="3" fill={primaryColor} />
                  <rect x={center + 1} y={padTop + plotH - cH} width={barW} height={cH} rx="3" fill={compareColor} />
                </>
              ) : (
                <rect x={center - barW / 2} y={padTop + plotH - pH} width={barW} height={pH} rx="4" fill={hovered?.idx === idx ? '#1d4ed8' : primaryColor} />
              )}
              {(data.length <= 16 || idx % 2 === 0) && (
                <text x={center} y={height - 10} textAnchor="middle" fontSize="10" fill="#64748b">
                  {d[labelKey]}
                </text>
              )}
            </g>
          );
        })}
      </svg>

      {hovered && (
        <div className="chart-tooltip small shadow-sm">
          <div className="fw-semibold">{hovered.item[labelKey]}</div>
          <div style={{ color: primaryColor }}>
            {primaryLabel}: {formatINR(hovered.item[valueKey])}
          </div>
          {compareKey && (
            <div className="text-secondary">
              {compareLabel}: {formatINR(hovered.item[compareKey])}
            </div>
          )}
        </div>
      )}
    </div>
  );
}
