const THEMES = {
    'ttdk-teal': {
        label: 'Teal Puskesmas',
        description: 'Identitas standar PKM Merdeka, bersih untuk layar dan cetak.',
        swatches: ['#0f766e', '#1d4ed8', '#f0fdfa'],
        canvasBg: '#ffffff',
        cardBg: '#ffffff',
        cardBorder: '#cbd5e1',
        connector: '#64748b',
        titleColor: '#0f172a',
        nameColor: '#1e293b',
        subtitleColor: '#475569',
        frameStyle: 'none',
        headerStyle: 'clean',
        solidTiers: [],
        accents: {
            brand: { bar: '#0f766e', badgeBg: '#ccfbf1', badgeText: '#115e59', tintBg: '#f0fdfa' },
            blue: { bar: '#1d4ed8', badgeBg: '#dbeafe', badgeText: '#1e40af', tintBg: '#eff6ff' },
            green: { bar: '#15803d', badgeBg: '#dcfce7', badgeText: '#166534', tintBg: '#f0fdf4' },
            orange: { bar: '#ca8a04', badgeBg: '#fef9c3', badgeText: '#854d0e', tintBg: '#fefce8' },
            neutral: { bar: '#475569', badgeBg: '#f1f5f9', badgeText: '#334155', tintBg: '#ffffff' },
        },
    },
    'instansi-blue': {
        label: 'Biru Instansi',
        description: 'Palet biru dinas resmi dengan garis struktural tegas.',
        swatches: ['#1e40af', '#0369a1', '#eff6ff'],
        canvasBg: '#ffffff',
        cardBg: '#ffffff',
        cardBorder: '#cbd5e1',
        connector: '#64748b',
        titleColor: '#0f172a',
        nameColor: '#1e293b',
        subtitleColor: '#475569',
        frameStyle: 'single',
        frameColor: '#cbd5e1',
        headerStyle: 'clean',
        solidTiers: [],
        accents: {
            brand: { bar: '#1e40af', badgeBg: '#dbeafe', badgeText: '#1e3a8a', tintBg: '#eff6ff' },
            blue: { bar: '#0369a1', badgeBg: '#e0f2fe', badgeText: '#075985', tintBg: '#f0f9ff' },
            green: { bar: '#0f766e', badgeBg: '#ccfbf1', badgeText: '#115e59', tintBg: '#f0fdfa' },
            orange: { bar: '#b45309', badgeBg: '#fef3c7', badgeText: '#92400e', tintBg: '#fffbeb' },
            neutral: { bar: '#334155', badgeBg: '#f1f5f9', badgeText: '#1e293b', tintBg: '#ffffff' },
        },
    },
    'kemenkes-hijau': {
        label: 'Hijau Kemenkes / ILP',
        description: 'Nuansa hijau zamrud kesehatan dengan aksen emas untuk akreditasi & ILP.',
        swatches: ['#047857', '#0d9488', '#b45309'],
        canvasBg: '#ffffff',
        cardBg: '#ffffff',
        cardBorder: '#a7f3d0',
        connector: '#047857',
        titleColor: '#064e3b',
        nameColor: '#1e293b',
        subtitleColor: '#475569',
        frameStyle: 'double',
        frameColor: '#047857',
        frameInnerColor: '#d97706',
        headerStyle: 'banner',
        headerBg: '#065f46',
        headerText: '#ffffff',
        headerSubtext: '#d1fae5',
        solidTiers: ['root'],
        accents: {
            brand: { bar: '#065f46', badgeBg: '#d1fae5', badgeText: '#065f46', tintBg: '#ecfdf5' },
            blue: { bar: '#0d9488', badgeBg: '#ccfbf1', badgeText: '#115e59', tintBg: '#f0fdfa' },
            green: { bar: '#15803d', badgeBg: '#dcfce7', badgeText: '#166534', tintBg: '#f0fdf4' },
            orange: { bar: '#b45309', badgeBg: '#fef3c7', badgeText: '#92400e', tintBg: '#fffbeb' },
            neutral: { bar: '#047857', badgeBg: '#ecfdf5', badgeText: '#065f46', tintBg: '#ffffff' },
        },
    },
    'pameran-klasik': {
        label: 'Pameran Elegan (Bingkai)',
        description: 'Bingkai ganda emas-navy untuk dipajang di ruang tunggu atau papan akrilik.',
        swatches: ['#0f2942', '#b45309', '#fdfbf7'],
        canvasBg: '#fdfbf7',
        cardBg: '#ffffff',
        cardBorder: '#cbd5e1',
        connector: '#334155',
        titleColor: '#0f2942',
        nameColor: '#1e293b',
        subtitleColor: '#475569',
        frameStyle: 'double',
        frameColor: '#0f2942',
        frameInnerColor: '#b45309',
        headerStyle: 'banner',
        headerBg: '#0f2942',
        headerText: '#ffffff',
        headerSubtext: '#fde68a',
        solidTiers: ['root'],
        accents: {
            brand: { bar: '#0f2942', badgeBg: '#fef3c7', badgeText: '#92400e', tintBg: '#f8fafc' },
            blue: { bar: '#1e3a5f', badgeBg: '#e0f2fe', badgeText: '#0c4a6e', tintBg: '#f0f9ff' },
            green: { bar: '#0f766e', badgeBg: '#ccfbf1', badgeText: '#115e59', tintBg: '#f0fdfa' },
            orange: { bar: '#b45309', badgeBg: '#fef3c7', badgeText: '#78350f', tintBg: '#fffbeb' },
            neutral: { bar: '#64748b', badgeBg: '#f1f5f9', badgeText: '#334155', tintBg: '#ffffff' },
        },
    },
    'poster-modern': {
        label: 'Poster Pameran (Kontras)',
        description: 'Kartu pimpinan & klaster berwarna solid penuh agar terbaca jelas dari jauh.',
        swatches: ['#0f766e', '#1e40af', '#f8fafc'],
        canvasBg: '#f8fafc',
        cardBg: '#ffffff',
        cardBorder: '#cbd5e1',
        connector: '#475569',
        titleColor: '#0f172a',
        nameColor: '#1e293b',
        subtitleColor: '#475569',
        frameStyle: 'single',
        frameColor: '#0f766e',
        headerStyle: 'banner',
        headerBg: '#0f766e',
        headerText: '#ffffff',
        headerSubtext: '#ccfbf1',
        solidTiers: ['root', 'cluster'],
        accents: {
            brand: { bar: '#0f766e', badgeBg: '#ccfbf1', badgeText: '#115e59', tintBg: '#f0fdfa' },
            blue: { bar: '#1e40af', badgeBg: '#dbeafe', badgeText: '#1e3a8a', tintBg: '#eff6ff' },
            green: { bar: '#15803d', badgeBg: '#dcfce7', badgeText: '#166534', tintBg: '#f0fdf4' },
            orange: { bar: '#c2410c', badgeBg: '#ffedd5', badgeText: '#9a3412', tintBg: '#fff7ed' },
            neutral: { bar: '#334155', badgeBg: '#e2e8f0', badgeText: '#1e293b', tintBg: '#ffffff' },
        },
    },
    monochrome: {
        label: 'SK Resmi (Monokrom)',
        description: 'Hitam putih presisi untuk lampiran SK dan cetak laser tanpa boros tinta.',
        swatches: ['#0f172a', '#475569', '#ffffff'],
        canvasBg: '#ffffff',
        cardBg: '#ffffff',
        cardBorder: '#1e293b',
        connector: '#1e293b',
        titleColor: '#0f172a',
        nameColor: '#1e293b',
        subtitleColor: '#475569',
        frameStyle: 'single',
        frameColor: '#0f172a',
        headerStyle: 'clean',
        solidTiers: [],
        accents: {
            brand: { bar: '#0f172a', badgeBg: '#e2e8f0', badgeText: '#0f172a', tintBg: '#f1f5f9' },
            blue: { bar: '#1e293b', badgeBg: '#f1f5f9', badgeText: '#0f172a', tintBg: '#f8fafc' },
            green: { bar: '#334155', badgeBg: '#f1f5f9', badgeText: '#1e293b', tintBg: '#ffffff' },
            orange: { bar: '#475569', badgeBg: '#f1f5f9', badgeText: '#1e293b', tintBg: '#f8fafc' },
            neutral: { bar: '#64748b', badgeBg: '#f8fafc', badgeText: '#334155', tintBg: '#ffffff' },
        },
    },
};

const ACCENT_OPTIONS = [
    { value: 'brand', label: 'Utama', swatch: '#0f766e' },
    { value: 'blue', label: 'Biru', swatch: '#1d4ed8' },
    { value: 'green', label: 'Hijau', swatch: '#15803d' },
    { value: 'orange', label: 'Kuning', swatch: '#ca8a04' },
    { value: 'neutral', label: 'Netral', swatch: '#475569' },
];

function escapeXml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function wrapLines(text, maxChars, maxLines) {
    const clean = String(text ?? '').trim();
    if (!clean) {
        return [];
    }

    const words = clean.split(/\s+/);
    const lines = [];
    let current = '';

    for (const word of words) {
        const candidate = current ? `${current} ${word}` : word;
        if (candidate.length <= maxChars) {
            current = candidate;
            continue;
        }

        if (current) {
            lines.push(current);
            current = word;
        } else {
            lines.push(word.slice(0, maxChars - 1) + '…');
            current = '';
        }

        if (lines.length === maxLines) {
            break;
        }
    }

    if (current && lines.length < maxLines) {
        lines.push(current.length > maxChars ? current.slice(0, maxChars - 1) + '…' : current);
    } else if (current && lines.length === maxLines) {
        const lastIdx = lines.length - 1;
        const last = lines[lastIdx];
        lines[lastIdx] = last.length >= maxChars ? last.slice(0, maxChars - 1) + '…' : `${last}…`;
    }

    return lines;
}

function slugifyFilename(text) {
    const slug = String(text ?? 'bagan-organisasi')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');

    return slug || 'bagan-organisasi';
}

function deepClone(value) {
    return JSON.parse(JSON.stringify(value));
}

function createNodeId() {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return 'node-' + crypto.randomUUID().slice(0, 8);
    }

    return 'node-' + Math.random().toString(36).slice(2, 10);
}

function hasCycleInNodes(nodes) {
    const parentMap = new Map();
    for (const node of nodes) {
        parentMap.set(node.id, node.parent_id || null);
    }

    for (const startId of parentMap.keys()) {
        const visited = new Set();
        let cursor = startId;
        while (cursor) {
            if (visited.has(cursor)) {
                return true;
            }
            visited.add(cursor);
            cursor = parentMap.get(cursor) || null;
        }
    }

    return false;
}

function buildTreeIndex(nodes) {
    const byId = new Map();
    const childrenMap = new Map();

    const sorted = [...nodes].sort((a, b) => (a.order ?? 0) - (b.order ?? 0));
    for (const n of sorted) {
        byId.set(n.id, n);
        childrenMap.set(n.id, []);
    }

    const roots = [];
    for (const n of sorted) {
        if (n.parent_id && byId.has(n.parent_id) && n.parent_id !== n.id) {
            childrenMap.get(n.parent_id).push(n);
        } else {
            roots.push(n);
        }
    }

    const descendantCount = new Map();
    const countDescendants = (id, seen = new Set()) => {
        if (seen.has(id)) {
            return 0;
        }
        seen.add(id);
        const kids = childrenMap.get(id) || [];
        let total = kids.length;
        for (const kid of kids) {
            total += countDescendants(kid.id, seen);
        }
        descendantCount.set(id, total);
        return total;
    };

    for (const root of roots) {
        countDescendants(root.id);
    }

    return { byId, childrenMap, roots, descendantCount };
}

/**
 * Hybrid A4 Columnar Layout (matching ILP Puskesmas Merdeka Excel chart):
 * - Level 0 (Kepala Puskesmas): centered at top
 * - Level 1 (PJ Klaster): horizontal row across top
 * - Level 2 (Sub-unit / Koordinator): stacked vertically below each Klaster with left spine
 * - Level 3+ (Pelaksana / Program): stacked vertically to the right of their Level 2 parent
 */
function computeHybridA4Layout(nodes) {
    const { childrenMap, roots, descendantCount } = buildTreeIndex(nodes);

    const padX = 20;
    const padY = 16;
    const rootW = 280;
    const rootH = 76;
    const l1W = 216;
    const l1H = 72;
    const l2W = 190;
    const l2H = 64;
    const l3W = 178;
    const l3H = 52;
    const spineOffset = 16;
    const l2ToL3Gap = 18;
    const l2GapY = 10;
    const l3GapY = 6;
    const colGap = 18;
    const rootToL1Gap = 30;
    const l1ToL2Gap = 18;

    const positionedNodes = [];
    const edges = [];

    const flattenDeepDescendants = (parentId, depth, out = [], seen = new Set()) => {
        if (seen.has(parentId)) {
            return out;
        }
        seen.add(parentId);
        const parentNode = nodes.find((n) => n.id === parentId);
        if (parentNode?.collapsed) {
            return out;
        }
        const kids = childrenMap.get(parentId) || [];
        for (const kid of kids) {
            out.push({ node: kid, indent: depth });
            flattenDeepDescendants(kid.id, depth + 1, out, seen);
        }
        return out;
    };

    let currentRootOffsetX = padX;
    let maxCanvasX = 800;
    let maxCanvasY = 420;

    roots.forEach((root, rootIdx) => {
        if (rootIdx > 0) {
            currentRootOffsetX += colGap * 2;
        }

        const allL1 = childrenMap.get(root.id) || [];
        const visibleL1 = root.collapsed ? [] : allL1;

        // Pre-measure each Level 1 column
        const columns = visibleL1.map((l1) => {
            const allL2 = childrenMap.get(l1.id) || [];
            const visibleL2 = l1.collapsed ? [] : allL2;

            let hasAnyL3 = false;
            const rows = visibleL2.map((l2) => {
                const allL3 = childrenMap.get(l2.id) || [];
                const l3List = l2.collapsed ? [] : flattenDeepDescendants(l2.id, 0);
                if (l3List.length > 0) {
                    hasAnyL3 = true;
                }

                const l3StackH =
                    l3List.length > 0
                        ? l3List.length * l3H + (l3List.length - 1) * l3GapY
                        : 0;
                const rowH = Math.max(l2H, l3StackH);

                return {
                    l2,
                    hasChildren: allL3.length > 0,
                    hiddenCount: l2.collapsed ? (descendantCount.get(l2.id) || 0) : 0,
                    l3List,
                    l3StackH,
                    rowH,
                };
            });

            const colWidth = hasAnyL3
                ? spineOffset + l2W + l2ToL3Gap + l3W
                : Math.max(l1W, spineOffset + l2W);

            return {
                l1,
                hasChildren: allL2.length > 0,
                hiddenCount: l1.collapsed ? (descendantCount.get(l1.id) || 0) : 0,
                rows,
                colWidth,
            };
        });

        const totalColsW =
            columns.length > 0
                ? columns.reduce((sum, c) => sum + c.colWidth, 0) + (columns.length - 1) * colGap
                : rootW;

        const treeWidth = Math.max(rootW, totalColsW);
        const rootX = currentRootOffsetX + (treeWidth - rootW) / 2;
        const rootY = padY;

        positionedNodes.push({
            node: root,
            x: rootX,
            y: rootY,
            w: rootW,
            h: rootH,
            tier: 'root',
            hasChildren: allL1.length > 0,
            hiddenCount: root.collapsed ? (descendantCount.get(root.id) || 0) : 0,
        });

        maxCanvasX = Math.max(maxCanvasX, rootX + rootW + padX);
        maxCanvasY = Math.max(maxCanvasY, rootY + rootH + padY);

        if (columns.length > 0) {
            const l1Y = rootY + rootH + rootToL1Gap;
            const busY = rootY + rootH + rootToL1Gap / 2;
            const rootCenterX = rootX + rootW / 2;

            // Vertical stem down from Root
            edges.push(`M ${rootCenterX} ${rootY + rootH} V ${busY}`);

            let colX = currentRootOffsetX + Math.max(0, (treeWidth - totalColsW) / 2);
            const l1Centers = [];

            columns.forEach((col) => {
                const l1X = colX + Math.max(0, (col.colWidth - l1W) / 2);
                const l1CenterX = l1X + l1W / 2;
                l1Centers.push(l1CenterX);

                // Drop from horizontal bus into Level 1 card
                edges.push(`M ${l1CenterX} ${busY} V ${l1Y}`);

                positionedNodes.push({
                    node: col.l1,
                    x: l1X,
                    y: l1Y,
                    w: l1W,
                    h: l1H,
                    tier: 'cluster',
                    hasChildren: col.hasChildren,
                    hiddenCount: col.hiddenCount,
                });

                maxCanvasX = Math.max(maxCanvasX, colX + col.colWidth + padX);
                maxCanvasY = Math.max(maxCanvasY, l1Y + l1H + padY);

                // Place Level 2 vertical spine and rows
                if (col.rows.length > 0) {
                    const spineX = colX + 6;
                    const l2X = colX + spineOffset;
                    const spineTopY = l1Y + l1H + 10;

                    // Connector from Level 1 bottom center to left vertical spine
                    edges.push(`M ${l1CenterX} ${l1Y + l1H} V ${spineTopY} H ${spineX}`);

                    let rowY = l1Y + l1H + l1ToL2Gap;
                    let lastL2MidY = spineTopY;

                    col.rows.forEach((row) => {
                        const l2Y = rowY + (row.rowH - l2H) / 2;
                        const l2MidY = l2Y + l2H / 2;
                        lastL2MidY = l2MidY;

                        // Horizontal tick from left spine to Level 2 card
                        edges.push(`M ${spineX} ${l2MidY} H ${l2X}`);

                        positionedNodes.push({
                            node: row.l2,
                            x: l2X,
                            y: l2Y,
                            w: l2W,
                            h: l2H,
                            tier: 'subunit',
                            hasChildren: row.hasChildren,
                            hiddenCount: row.hiddenCount,
                        });

                        // Place Level 3+ vertical stack to the right of Level 2 card
                        if (row.l3List.length > 0) {
                            const l3BaseX = l2X + l2W + l2ToL3Gap;
                            const bracketX = l2X + l2W + l2ToL3Gap / 2;
                            let l3Y = rowY + (row.rowH - row.l3StackH) / 2;

                            // Stem from Level 2 right-center to bracket
                            edges.push(`M ${l2X + l2W} ${l2MidY} H ${bracketX}`);

                            let firstL3MidY = l2MidY;
                            let lastL3MidY = l2MidY;

                            row.l3List.forEach((entry, idx) => {
                                const indentPx = Math.min(entry.indent, 2) * 10;
                                const cardX = l3BaseX + indentPx;
                                const cardW = l3W - indentPx;
                                const cardMidY = l3Y + l3H / 2;

                                if (idx === 0) {
                                    firstL3MidY = cardMidY;
                                }
                                lastL3MidY = cardMidY;

                                edges.push(`M ${bracketX} ${cardMidY} H ${cardX}`);

                                const itemKids = childrenMap.get(entry.node.id) || [];
                                positionedNodes.push({
                                    node: entry.node,
                                    x: cardX,
                                    y: l3Y,
                                    w: cardW,
                                    h: l3H,
                                    tier: 'staff',
                                    hasChildren: itemKids.length > 0,
                                    hiddenCount: entry.node.collapsed
                                        ? (descendantCount.get(entry.node.id) || 0)
                                        : 0,
                                });

                                l3Y += l3H + l3GapY;
                            });

                            const bracketTop = Math.min(l2MidY, firstL3MidY);
                            const bracketBottom = Math.max(l2MidY, lastL3MidY);
                            edges.push(`M ${bracketX} ${bracketTop} V ${bracketBottom}`);
                        }

                        rowY += row.rowH + l2GapY;
                        maxCanvasY = Math.max(maxCanvasY, rowY + padY);
                    });

                    // Vertical spine line down to last Level 2 card
                    edges.push(`M ${spineX} ${spineTopY} V ${lastL2MidY}`);
                }

                colX += col.colWidth + colGap;
            });

            // Horizontal bus bar spanning all Level 1 columns
            if (l1Centers.length > 1) {
                edges.push(`M ${l1Centers[0]} ${busY} H ${l1Centers[l1Centers.length - 1]}`);
            } else if (l1Centers.length === 1 && l1Centers[0] !== rootCenterX) {
                edges.push(`M ${rootCenterX} ${busY} H ${l1Centers[0]}`);
            }
        }

        currentRootOffsetX += treeWidth;
    });

    return {
        nodes: positionedNodes,
        edges,
        width: Math.ceil(maxCanvasX),
        height: Math.ceil(maxCanvasY),
    };
}

/**
 * Compute tidy tree coordinates for standard vertical, horizontal, or hybrid-a4 org charts.
 */
function computeOrgLayout(nodes, orientation) {
    if (orientation === 'hybrid-a4') {
        return computeHybridA4Layout(nodes);
    }

    const isHorizontal = orientation === 'horizontal';
    const cardW = isHorizontal ? 248 : 228;
    const cardH = isHorizontal ? 104 : 112;
    const gapSibling = isHorizontal ? 20 : 28;
    const gapLevel = isHorizontal ? 60 : 54;
    const padX = 48;
    const padY = 40;

    const { childrenMap, roots, descendantCount } = buildTreeIndex(nodes);

    const subtreeSpan = new Map();
    const primaryUnit = isHorizontal ? cardH : cardW;

    const measure = (node, seen = new Set()) => {
        if (seen.has(node.id)) {
            subtreeSpan.set(node.id, primaryUnit);
            return primaryUnit;
        }
        seen.add(node.id);

        const kids = node.collapsed ? [] : (childrenMap.get(node.id) || []);
        if (kids.length === 0) {
            subtreeSpan.set(node.id, primaryUnit);
            return primaryUnit;
        }

        let sum = 0;
        kids.forEach((kid, index) => {
            sum += measure(kid, seen);
            if (index > 0) {
                sum += gapSibling;
            }
        });

        const span = Math.max(primaryUnit, sum);
        subtreeSpan.set(node.id, span);
        return span;
    };

    roots.forEach((root) => measure(root));

    const positionedNodes = [];
    const edges = [];

    const place = (node, depth, spanStart, seen = new Set()) => {
        if (seen.has(node.id)) {
            return;
        }
        seen.add(node.id);

        const span = subtreeSpan.get(node.id) || primaryUnit;
        const centerOffset = spanStart + (span - primaryUnit) / 2;

        const x = isHorizontal
            ? padX + depth * (cardW + gapLevel)
            : padX + centerOffset;
        const y = isHorizontal
            ? padY + centerOffset
            : padY + depth * (cardH + gapLevel);

        const allKids = childrenMap.get(node.id) || [];
        positionedNodes.push({
            node,
            x,
            y,
            w: cardW,
            h: cardH,
            tier: 'standard',
            hasChildren: allKids.length > 0,
            hiddenCount: node.collapsed ? (descendantCount.get(node.id) || 0) : 0,
        });

        const visibleKids = node.collapsed ? [] : allKids;
        if (visibleKids.length === 0) {
            return;
        }

        let totalKidsSpan = 0;
        visibleKids.forEach((kid, idx) => {
            totalKidsSpan += subtreeSpan.get(kid.id) || primaryUnit;
            if (idx > 0) {
                totalKidsSpan += gapSibling;
            }
        });

        let cursor = spanStart + Math.max(0, (span - totalKidsSpan) / 2);

        for (const kid of visibleKids) {
            const kidSpan = subtreeSpan.get(kid.id) || primaryUnit;
            const kidCenterOffset = cursor + (kidSpan - primaryUnit) / 2;

            const kidX = isHorizontal
                ? padX + (depth + 1) * (cardW + gapLevel)
                : padX + kidCenterOffset;
            const kidY = isHorizontal
                ? padY + kidCenterOffset
                : padY + (depth + 1) * (cardH + gapLevel);

            if (isHorizontal) {
                const startX = x + cardW;
                const startY = y + cardH / 2;
                const endX = kidX;
                const endY = kidY + cardH / 2;
                const midX = startX + gapLevel / 2;
                edges.push(`M ${startX} ${startY} H ${midX} V ${endY} H ${endX}`);
            } else {
                const startX = x + cardW / 2;
                const startY = y + cardH;
                const endX = kidX + cardW / 2;
                const endY = kidY;
                const midY = startY + gapLevel / 2;
                edges.push(`M ${startX} ${startY} V ${midY} H ${endX} V ${endY}`);
            }

            place(kid, depth + 1, cursor, seen);
            cursor += kidSpan + gapSibling;
        }
    };

    let rootCursor = 0;
    roots.forEach((root, idx) => {
        if (idx > 0) {
            rootCursor += gapSibling * 1.5;
        }
        place(root, 0, rootCursor);
        rootCursor += subtreeSpan.get(root.id) || primaryUnit;
    });

    let maxX = 400;
    let maxY = 260;
    for (const item of positionedNodes) {
        maxX = Math.max(maxX, item.x + item.w + padX);
        maxY = Math.max(maxY, item.y + item.h + padY);
    }

    return {
        nodes: positionedNodes,
        edges,
        width: Math.ceil(maxX),
        height: Math.ceil(maxY),
    };
}

/**
 * Render a single node card SVG snippet (shared by interactive preview and export).
 */
function renderCardSvg(item, { theme, orientation, selectedNodeId, interactive }) {
    const { node, x, y, w, h, tier, hasChildren, hiddenCount } = item;
    const isSelected = interactive && selectedNodeId === node.id;
    const accent = theme.accents[node.accent] || theme.accents.brand;
    const isCompact = tier && tier !== 'standard';

    const isSolidCard = Array.isArray(theme.solidTiers) && theme.solidTiers.includes(tier);

    const cardFill = isSolidCard
        ? accent.bar
        : tier === 'root' || tier === 'cluster' || (tier === 'staff' && node.accent === 'orange')
            ? accent.tintBg || theme.cardBg
            : theme.cardBg;

    const borderColor = isSelected
        ? '#0f766e'
        : isSolidCard || tier === 'root' || tier === 'cluster'
            ? accent.bar
            : theme.cardBorder;

    const borderWidth = isSelected ? 2.2 : tier === 'root' || tier === 'cluster' ? 1.8 : 1.3;

    const selectionRingSvg = isSelected
        ? `<rect x="${x - 4}" y="${y - 4}" width="${w + 8}" height="${h + 8}" rx="${isCompact ? 11 : 15}" fill="none" stroke="#0f766e" stroke-width="2.5" stroke-dasharray="5 3" />`
        : '';

    let textContentSvg = '';

    if (tier === 'root' || tier === 'cluster') {
        const maxTitleChars = tier === 'root' ? 26 : 22;
        const titleLines = wrapLines(node.title || 'Tanpa Jabatan', maxTitleChars, 2);
        const nameText = wrapLines(node.name || '', maxTitleChars + 2, 1)[0] || '';
        const centerX = x + w / 2;
        const lineH = tier === 'root' ? 17 : 16;
        const startY = titleLines.length > 1 ? y + 26 : y + 32;
        const resolvedTitleColor = isSolidCard ? '#ffffff' : theme.titleColor;
        const resolvedNameColor = isSolidCard ? '#e2e8f0' : accent.badgeText;

        const titleSvg = titleLines
            .map(
                (line, i) =>
                    `<text x="${centerX}" y="${startY + i * lineH}" text-anchor="middle" font-size="${tier === 'root' ? 15 : 13.5}" font-weight="800" fill="${resolvedTitleColor}">${escapeXml(line)}</text>`
            )
            .join('');

        const nameY = startY + titleLines.length * lineH + 4;
        const nameSvg = nameText
            ? `<text x="${centerX}" y="${nameY}" text-anchor="middle" font-size="${tier === 'root' ? 13.5 : 12.5}" font-weight="700" fill="${resolvedNameColor}">${escapeXml(nameText)}</text>`
            : '';

        textContentSvg = `${titleSvg}${nameSvg}`;
    } else if (tier === 'subunit' || tier === 'staff') {
        const isStaff = tier === 'staff';
        const pad = isStaff ? 9 : 10;
        const titleFont = isStaff ? 12 : 12.5;
        const nameFont = isStaff ? 11.5 : 12;
        const maxChars = isStaff ? 22 : 23;
        const titleLines = wrapLines(node.title || 'Tanpa Jabatan', maxChars, 2);
        const nameText = wrapLines(node.name || '', maxChars + 2, 1)[0] || '';
        const subtitleText = !isStaff ? (wrapLines(node.subtitle || '', maxChars + 4, 1)[0] || '') : '';

        const totalLines = titleLines.length + (nameText ? 1 : 0) + (subtitleText ? 1 : 0);
        const lineH = isStaff ? 14 : 15;
        const blockH = totalLines * lineH;
        let cursorY = y + Math.max(17, (h - blockH) / 2 + 12);

        const titleSvg = titleLines
            .map((line) => {
                const el = `<text x="${x + pad}" y="${cursorY}" font-size="${titleFont}" font-weight="700" fill="${theme.titleColor}">${escapeXml(line)}</text>`;
                cursorY += lineH;
                return el;
            })
            .join('');

        const nameSvg = nameText
            ? (() => {
                  const el = `<text x="${x + pad}" y="${cursorY}" font-size="${nameFont}" font-weight="600" fill="${theme.nameColor}">${escapeXml(nameText)}</text>`;
                  cursorY += lineH - 1;
                  return el;
              })()
            : '';

        const subSvg = subtitleText
            ? `<text x="${x + pad}" y="${cursorY}" font-size="10.5" font-weight="500" fill="${theme.subtitleColor}">${escapeXml(subtitleText)}</text>`
            : '';

        textContentSvg = `${titleSvg}${nameSvg}${subSvg}`;
    } else {
        const titleLines = wrapLines(node.title || 'Tanpa Jabatan', 24, 2);
        const nameText = wrapLines(node.name || '', 26, 1)[0] || '';
        const subtitleText = wrapLines(node.subtitle || '', 30, 1)[0] || '';
        const badgeText = (node.badge || '').trim().slice(0, 18);

        let cursorY = y + 35;
        let badgeSvg = '';
        if (badgeText) {
            const badgeW = Math.min(w - 28, Math.max(48, badgeText.length * 7 + 16));
            badgeSvg = `
                <rect x="${x + 14}" y="${y + 13}" width="${badgeW}" height="19" rx="6" fill="${accent.badgeBg}" />
                <text x="${x + 14 + badgeW / 2}" y="${y + 26}" text-anchor="middle" font-size="11" font-weight="700" fill="${accent.badgeText}">${escapeXml(badgeText)}</text>
            `;
            cursorY = y + 49;
        }

        const titleSvg = titleLines
            .map((line, i) => {
                const ly = cursorY + i * 17;
                return `<text x="${x + 14}" y="${ly}" font-size="14.5" font-weight="700" fill="${theme.titleColor}">${escapeXml(line)}</text>`;
            })
            .join('');

        const afterTitleY = cursorY + Math.max(1, titleLines.length) * 17 + 4;
        const nameSvg = nameText
            ? `<text x="${x + 14}" y="${afterTitleY}" font-size="13" font-weight="600" fill="${theme.nameColor}">${escapeXml(nameText)}</text>`
            : '';

        const subY = nameText ? afterTitleY + 16 : afterTitleY;
        const subtitleSvg = subtitleText
            ? `<text x="${x + 14}" y="${subY}" font-size="11.5" font-weight="500" fill="${theme.subtitleColor}">${escapeXml(subtitleText)}</text>`
            : '';

        textContentSvg = `${badgeSvg}${titleSvg}${nameSvg}${subtitleSvg}`;
    }

    let collapseSvg = '';
    if (interactive && hasChildren) {
        const isHorizontalEdge = orientation === 'horizontal' || tier === 'subunit';
        const pillW = node.collapsed ? 34 : 24;
        const pillH = isCompact ? 18 : 22;
        const pillX = isHorizontalEdge ? x + w - pillW / 2 : x + w / 2 - pillW / 2;
        const pillY = isHorizontalEdge ? y + h / 2 - pillH / 2 : y + h - pillH / 2;
        const pillFill = node.collapsed ? '#0f766e' : '#ffffff';
        const pillTextColor = node.collapsed ? '#ffffff' : '#0f766e';
        const pillLabel = node.collapsed ? `+${hiddenCount}` : '−';

        collapseSvg = `
            <g data-org-interactive data-collapse-id="${escapeXml(node.id)}" style="cursor: pointer;">
                <rect x="${pillX}" y="${pillY}" width="${pillW}" height="${pillH}" rx="${pillH / 2}" fill="${pillFill}" stroke="#0f766e" stroke-width="1.5" />
                <text x="${pillX + pillW / 2}" y="${pillY + pillH / 2 + 3.5}" text-anchor="middle" font-size="${isCompact ? 9.5 : 11}" font-weight="700" fill="${pillTextColor}">${escapeXml(pillLabel)}</text>
            </g>
        `;
    }

    const radius = isCompact ? 8 : 12;
    const barH = isCompact ? 4.5 : 6;
    const accentBarSvg = isSolidCard
        ? ''
        : tier === 'staff'
            ? `<rect x="${x}" y="${y + 1}" width="4" height="${h - 2}" rx="2" fill="${accent.bar}" />`
            : `<path d="M ${x + radius} ${y} H ${x + w - radius} Q ${x + w} ${y} ${x + w} ${y + barH} V ${y + barH} H ${x} V ${y + barH} Q ${x} ${y} ${x + radius} ${y} Z" fill="${accent.bar}" />`;

    const groupAttrs = interactive
        ? `data-org-interactive data-node-id="${escapeXml(node.id)}" style="cursor: pointer;"`
        : '';

    return `
        <g ${groupAttrs}>
            ${selectionRingSvg}
            <rect x="${x}" y="${y}" width="${w}" height="${h}" rx="${radius}" fill="${cardFill}" stroke="${borderColor}" stroke-width="${borderWidth}" />
            ${accentBarSvg}
            ${textContentSvg}
            ${collapseSvg}
        </g>
    `;
}

/**
 * Build interactive SVG string rendered inside the HTML canvas wrapper.
 */
function buildInteractiveSvg({ draft, layout, theme, selectedNodeId }) {
    const edgePaths = layout.edges
        .map(
            (d) =>
                `<path d="${d}" fill="none" stroke="${theme.connector}" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />`
        )
        .join('\n');

    const cardMarkup = layout.nodes
        .map((item) =>
            renderCardSvg(item, {
                theme,
                orientation: draft.orientation || 'hybrid-a4',
                selectedNodeId,
                interactive: true,
            })
        )
        .join('\n');

    return `<svg xmlns="http://www.w3.org/2000/svg" width="${layout.width}" height="${layout.height}" viewBox="0 0 ${layout.width} ${layout.height}" class="block overflow-visible" role="img" aria-label="${escapeXml('Bagan organisasi ' + (draft.title || ''))}" style="font-family: Manrope, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;">
        <g>${edgePaths}</g>
        <g>${cardMarkup}</g>
    </svg>`;
}

/**
 * Build standalone SVG string for export (PNG, SVG download, Print/PDF, and A4 Preview).
 */
function buildExportSvgData({ title, subtitle, orientation, themeKey, nodes }) {
    const theme = THEMES[themeKey] || THEMES['ttdk-teal'];
    const layout = computeOrgLayout(nodes, orientation);
    const hasHeader = Boolean((title && title.trim()) || (subtitle && subtitle.trim()));
    const hasFrame = theme.frameStyle && theme.frameStyle !== 'none';
    const framePad = hasFrame ? 24 : 0;
    const headerHeight = hasHeader ? (theme.headerStyle === 'banner' ? 88 : 76) : 12;
    const totalWidth = Math.max(layout.width, 640) + framePad * 2;
    const totalHeight = layout.height + headerHeight + 20 + framePad * 2;
    const contentOffsetX = Math.max(framePad, Math.floor((totalWidth - layout.width) / 2));

    const edgePaths = layout.edges
        .map(
            (d) =>
                `<path d="${d}" fill="none" stroke="${theme.connector}" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />`
        )
        .join('\n');

    const cardMarkup = layout.nodes
        .map((item) =>
            renderCardSvg(item, {
                theme,
                orientation,
                selectedNodeId: null,
                interactive: false,
            })
        )
        .join('\n');

    let frameSvg = '';
    if (theme.frameStyle === 'double') {
        const outerColor = theme.frameColor || '#0f2942';
        const innerColor = theme.frameInnerColor || '#b45309';
        frameSvg = `
            <rect x="10" y="10" width="${totalWidth - 20}" height="${totalHeight - 20}" rx="10" fill="none" stroke="${outerColor}" stroke-width="3" />
            <rect x="17" y="17" width="${totalWidth - 34}" height="${totalHeight - 34}" rx="6" fill="none" stroke="${innerColor}" stroke-width="1.2" />
        `;
    } else if (theme.frameStyle === 'single') {
        const borderCol = theme.frameColor || '#cbd5e1';
        frameSvg = `
            <rect x="12" y="12" width="${totalWidth - 24}" height="${totalHeight - 24}" rx="8" fill="none" stroke="${borderCol}" stroke-width="2" />
        `;
    }

    let headerSvg = '';
    if (hasHeader) {
        if (theme.headerStyle === 'banner') {
            const bannerX = hasFrame ? 26 : 20;
            const bannerY = hasFrame ? 26 : 14;
            const bannerW = totalWidth - bannerX * 2;
            const bannerH = subtitle ? 68 : 50;
            headerSvg = `
                <rect x="${bannerX}" y="${bannerY}" width="${bannerW}" height="${bannerH}" rx="8" fill="${theme.headerBg || '#0f2942'}" />
                <text x="${totalWidth / 2}" y="${bannerY + (subtitle ? 31 : 32)}" text-anchor="middle" font-size="22" font-weight="800" fill="${theme.headerText || '#ffffff'}">${escapeXml(title || '')}</text>
                ${subtitle ? `<text x="${totalWidth / 2}" y="${bannerY + 53}" text-anchor="middle" font-size="13.5" font-weight="600" fill="${theme.headerSubtext || '#e2e8f0'}">${escapeXml(subtitle)}</text>` : ''}
            `;
        } else {
            const topY = hasFrame ? 24 : 0;
            headerSvg = `
                <text x="${totalWidth / 2}" y="${topY + 34}" text-anchor="middle" font-size="22" font-weight="800" fill="${theme.titleColor}">${escapeXml(title || '')}</text>
                ${subtitle ? `<text x="${totalWidth / 2}" y="${topY + 56}" text-anchor="middle" font-size="14" font-weight="500" fill="${theme.subtitleColor}">${escapeXml(subtitle)}</text>` : ''}
                <line x1="${framePad + 24}" y1="${topY + headerHeight - 8}" x2="${totalWidth - framePad - 24}" y2="${topY + headerHeight - 8}" stroke="${theme.frameColor || '#cbd5e1'}" stroke-width="1.2" />
            `;
        }
    }

    const svg = `<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" width="${totalWidth}" height="${totalHeight}" viewBox="0 0 ${totalWidth} ${totalHeight}" preserveAspectRatio="xMidYMid meet" style="font-family: Manrope, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;">
    <rect width="100%" height="100%" fill="${theme.canvasBg}" />
    ${frameSvg}
    ${headerSvg}
    <g transform="translate(${contentOffsetX}, ${framePad + headerHeight})">
        ${edgePaths}
        ${cardMarkup}
    </g>
</svg>`;

    return { svg, width: totalWidth, height: totalHeight };
}

function buildExportSvg(params) {
    return buildExportSvgData(params).svg;
}

window.orgChartApp = function orgChartApp(config) {
    return {
        charts: deepClone(config.charts || []),
        templates: deepClone(config.templates || []),
        endpoints: config.endpoints || {},
        csrfToken: config.csrfToken || '',

        activeChartId: null,
        draft: null,
        selectedNodeId: null,
        activeTab: 'charts',
        dirty: false,

        saving: false,
        creating: false,
        deleting: false,
        exportMenuOpen: false,
        templateModalOpen: false,
        importModalOpen: false,
        importMode: 'new',
        importError: '',
        importPreview: null,
        errorMessage: '',
        statusMessage: '',

        // A4 Preview mode: 'off' | 'landscape' | 'portrait'
        a4Preview: 'off',

        // Canvas viewport state
        zoom: 1,
        panX: 0,
        panY: 0,
        isPanning: false,
        panStartX: 0,
        panStartY: 0,
        panOriginX: 0,
        panOriginY: 0,

        // Undo / redo stacks
        history: [],
        future: [],

        accentOptions: ACCENT_OPTIONS,
        themes: THEMES,
        themeList: Object.entries(THEMES).map(([key, value]) => ({
            key,
            label: value.label,
            description: value.description,
            swatches: value.swatches || [],
        })),

        init() {
            if (this.charts.length > 0) {
                this.selectChart(this.charts[0].id, { skipConfirm: true });
            }

            this.$nextTick(() => {
                if (this.draft) {
                    this.fitToView();
                }
            });
        },

        get activeTheme() {
            const key = this.draft?.theme || 'ttdk-teal';
            return THEMES[key] || THEMES['ttdk-teal'];
        },

        get layout() {
            if (!this.draft || !Array.isArray(this.draft.nodes) || this.draft.nodes.length === 0) {
                return { nodes: [], edges: [], width: 600, height: 320 };
            }

            return computeOrgLayout(this.draft.nodes, this.draft.orientation || 'hybrid-a4');
        },

        get interactiveSvg() {
            if (!this.draft) {
                return '';
            }

            return buildInteractiveSvg({
                draft: this.draft,
                layout: this.layout,
                theme: this.activeTheme,
                selectedNodeId: this.selectedNodeId,
            });
        },

        get a4PreviewSvg() {
            if (!this.draft || this.a4Preview === 'off') {
                return '';
            }

            return buildExportSvg({
                title: this.draft.title,
                subtitle: this.draft.subtitle,
                orientation: this.draft.orientation || 'hybrid-a4',
                themeKey: this.draft.theme,
                nodes: this.draft.nodes,
            });
        },

        handleCanvasClick(event) {
            const collapseEl = event.target.closest('[data-collapse-id]');
            if (collapseEl) {
                event.stopPropagation();
                this.toggleCollapse(collapseEl.getAttribute('data-collapse-id'));
                return;
            }

            const nodeEl = event.target.closest('[data-node-id]');
            if (nodeEl) {
                event.stopPropagation();
                this.selectNode(nodeEl.getAttribute('data-node-id'));
            }
        },

        handleCanvasDoubleClick(event) {
            if (event.target.closest('[data-collapse-id]')) {
                return;
            }

            const nodeEl = event.target.closest('[data-node-id]');
            if (nodeEl) {
                event.stopPropagation();
                this.addChildNode(nodeEl.getAttribute('data-node-id'));
            }
        },

        get selectedNode() {
            if (!this.draft || !this.selectedNodeId) {
                return null;
            }

            return this.draft.nodes.find((n) => n.id === this.selectedNodeId) || null;
        },

        get availableParents() {
            if (!this.draft || !this.selectedNodeId) {
                return [];
            }

            const excluded = this.collectDescendantIds(this.selectedNodeId);
            excluded.add(this.selectedNodeId);

            return this.draft.nodes.filter((n) => !excluded.has(n.id));
        },

        orientationLabel(value) {
            if (value === 'hybrid-a4') {
                return 'Klaster A4';
            }
            if (value === 'horizontal') {
                return 'Horizontal';
            }
            return 'Vertikal';
        },

        collectDescendantIds(rootId) {
            const result = new Set();
            if (!this.draft) {
                return result;
            }

            const queue = [rootId];
            while (queue.length > 0) {
                const current = queue.shift();
                for (const node of this.draft.nodes) {
                    if (node.parent_id === current && !result.has(node.id)) {
                        result.add(node.id);
                        queue.push(node.id);
                    }
                }
            }

            return result;
        },

        pushHistory() {
            if (!this.draft) {
                return;
            }

            this.history.push(deepClone(this.draft));
            if (this.history.length > 30) {
                this.history.shift();
            }
            this.future = [];
            this.dirty = true;
        },

        undo() {
            if (this.history.length === 0) {
                return;
            }

            this.future.push(deepClone(this.draft));
            this.draft = this.history.pop();
            this.dirty = true;
            if (this.selectedNodeId && !this.draft.nodes.some((n) => n.id === this.selectedNodeId)) {
                this.selectedNodeId = this.draft.nodes[0]?.id || null;
            }
        },

        redo() {
            if (this.future.length === 0) {
                return;
            }

            this.history.push(deepClone(this.draft));
            this.draft = this.future.pop();
            this.dirty = true;
        },

        notify(message, isError = false) {
            if (isError) {
                this.errorMessage = message;
                this.statusMessage = '';
            } else {
                this.statusMessage = message;
                this.errorMessage = '';
                window.setTimeout(() => {
                    if (this.statusMessage === message) {
                        this.statusMessage = '';
                    }
                }, 4000);
            }
        },

        selectChart(chartId, options = {}) {
            if (!options.skipConfirm && this.dirty && this.activeChartId !== chartId) {
                const proceed = window.confirm('Ada perubahan yang belum disimpan. Pindah bagan tanpa menyimpan?');
                if (!proceed) {
                    return;
                }
            }

            const found = this.charts.find((c) => c.id === chartId);
            if (!found) {
                return;
            }

            this.activeChartId = found.id;
            this.draft = deepClone(found);
            this.selectedNodeId = this.draft.nodes[0]?.id || null;
            this.dirty = false;
            this.history = [];
            this.future = [];
            this.errorMessage = '';

            this.$nextTick(() => this.fitToView());
        },

        selectNode(nodeId) {
            this.selectedNodeId = nodeId;
            this.activeTab = 'editor';
        },

        markDirty() {
            this.dirty = true;
        },

        addChildNode(parentId = null) {
            if (!this.draft) {
                return;
            }

            this.pushHistory();
            const targetParentId = parentId ?? this.selectedNodeId ?? null;

            if (targetParentId) {
                const parent = this.draft.nodes.find((n) => n.id === targetParentId);
                if (parent && parent.collapsed) {
                    parent.collapsed = false;
                }
            }

            const maxOrder = this.draft.nodes.reduce((max, n) => Math.max(max, Number(n.order || 0)), 0);
            const newNode = {
                id: createNodeId(),
                parent_id: targetParentId,
                title: targetParentId ? 'Jabatan / Unit Baru' : 'Pimpinan Baru',
                name: '[Nama Pejabat]',
                subtitle: '',
                badge: '',
                accent: targetParentId ? 'neutral' : 'brand',
                collapsed: false,
                order: maxOrder + 1,
            };

            this.draft.nodes.push(newNode);
            this.selectedNodeId = newNode.id;
            this.activeTab = 'editor';
        },

        deleteSelectedNode() {
            if (!this.draft || !this.selectedNodeId) {
                return;
            }

            if (this.draft.nodes.length <= 1) {
                this.notify('Bagan minimal harus memiliki satu node.', true);
                return;
            }

            const descendants = this.collectDescendantIds(this.selectedNodeId);
            const totalToRemove = descendants.size + 1;

            if (totalToRemove >= this.draft.nodes.length) {
                this.notify('Tidak dapat menghapus seluruh node dalam bagan. Sisakan minimal satu node.', true);
                return;
            }

            if (descendants.size > 0) {
                const confirmed = window.confirm(
                    `Node ini memiliki ${descendants.size} bawahan. Menghapus node ini juga akan menghapus seluruh bawahannya. Lanjutkan?`
                );
                if (!confirmed) {
                    return;
                }
            }

            this.pushHistory();
            const toRemove = new Set([this.selectedNodeId, ...descendants]);
            const parentId = this.selectedNode?.parent_id || null;
            this.draft.nodes = this.draft.nodes.filter((n) => !toRemove.has(n.id));
            this.selectedNodeId = parentId || this.draft.nodes[0]?.id || null;
        },

        moveSelectedSibling(direction) {
            if (!this.draft || !this.selectedNode) {
                return;
            }

            const parentId = this.selectedNode.parent_id || null;
            const siblings = this.draft.nodes
                .filter((n) => (n.parent_id || null) === parentId)
                .sort((a, b) => (a.order ?? 0) - (b.order ?? 0));

            const idx = siblings.findIndex((n) => n.id === this.selectedNode.id);
            const swapIdx = idx + direction;
            if (idx < 0 || swapIdx < 0 || swapIdx >= siblings.length) {
                return;
            }

            this.pushHistory();
            siblings.forEach((s, i) => {
                s.order = i;
            });
            const temp = siblings[idx].order;
            siblings[idx].order = siblings[swapIdx].order;
            siblings[swapIdx].order = temp;
        },

        toggleCollapse(nodeId) {
            if (!this.draft) {
                return;
            }

            const node = this.draft.nodes.find((n) => n.id === nodeId);
            if (!node) {
                return;
            }

            node.collapsed = !node.collapsed;
            this.dirty = true;
        },

        expandAll() {
            if (!this.draft) {
                return;
            }

            this.draft.nodes.forEach((n) => {
                n.collapsed = false;
            });
            this.dirty = true;
            this.$nextTick(() => this.fitToView());
        },

        collapseAll() {
            if (!this.draft) {
                return;
            }

            const parentIds = new Set(this.draft.nodes.map((n) => n.parent_id).filter(Boolean));
            this.draft.nodes.forEach((n) => {
                if (n.parent_id !== null && parentIds.has(n.id)) {
                    n.collapsed = true;
                }
            });
            this.dirty = true;
            this.$nextTick(() => this.fitToView());
        },

        setOrientation(value) {
            if (!this.draft || this.draft.orientation === value) {
                return;
            }

            this.pushHistory();
            this.draft.orientation = value;
            this.$nextTick(() => this.fitToView());
        },

        setTheme(value) {
            if (!this.draft || !THEMES[value] || this.draft.theme === value) {
                return;
            }

            this.pushHistory();
            this.draft.theme = value;
        },

        cycleA4Preview() {
            if (this.a4Preview === 'off') {
                this.a4Preview = 'landscape';
            } else if (this.a4Preview === 'landscape') {
                this.a4Preview = 'portrait';
            } else {
                this.a4Preview = 'off';
                this.$nextTick(() => this.fitToView());
            }
        },

        // Viewport zoom & pan
        zoomIn() {
            this.zoom = Math.min(2.2, Number((this.zoom + 0.15).toFixed(2)));
        },

        zoomOut() {
            this.zoom = Math.max(0.25, Number((this.zoom - 0.15).toFixed(2)));
        },

        resetZoom() {
            this.zoom = 1;
            this.panX = 0;
            this.panY = 0;
        },

        fitToView() {
            const container = this.$refs.canvasViewport;
            if (!container || !this.draft) {
                return;
            }

            const rect = container.getBoundingClientRect();
            if (rect.width <= 0 || rect.height <= 0) {
                return;
            }

            const { width, height } = this.layout;
            const scaleX = (rect.width - 32) / width;
            const scaleY = (rect.height - 32) / height;
            const fitted = Math.max(0.28, Math.min(1.15, Math.min(scaleX, scaleY)));

            this.zoom = Number(fitted.toFixed(2));
            this.panX = Math.round((rect.width - width * this.zoom) / 2);
            this.panY = Math.round(Math.max(16, (rect.height - height * this.zoom) / 2));
        },

        onWheel(event) {
            if (!this.draft || this.a4Preview !== 'off') {
                return;
            }

            const delta = event.deltaY < 0 ? 0.08 : -0.08;
            this.zoom = Math.max(0.25, Math.min(2.2, Number((this.zoom + delta).toFixed(2))));
        },

        startPan(event) {
            if (this.a4Preview !== 'off' || event.target.closest('[data-org-interactive]')) {
                return;
            }

            this.isPanning = true;
            this.panStartX = event.clientX;
            this.panStartY = event.clientY;
            this.panOriginX = this.panX;
            this.panOriginY = this.panY;
        },

        onPan(event) {
            if (!this.isPanning) {
                return;
            }

            this.panX = this.panOriginX + (event.clientX - this.panStartX);
            this.panY = this.panOriginY + (event.clientY - this.panStartY);
        },

        endPan() {
            this.isPanning = false;
        },

        // CRUD persistence
        async createFromTemplate(templateKey) {
            this.creating = true;
            this.errorMessage = '';

            try {
                const response = await fetch(this.endpoints.store, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: JSON.stringify({ template_key: templateKey }),
                });

                const payload = await response.json();
                if (!response.ok) {
                    throw new Error(payload.message || 'Gagal membuat bagan baru.');
                }

                this.charts.unshift(payload.chart);
                this.templateModalOpen = false;
                this.selectChart(payload.chart.id, { skipConfirm: true });
                this.notify(payload.message || 'Bagan organisasi berhasil dibuat.');
            } catch (error) {
                this.notify(error.message || 'Terjadi kesalahan saat membuat bagan.', true);
            } finally {
                this.creating = false;
            }
        },

        async saveChart() {
            if (!this.draft || !this.activeChartId) {
                return;
            }

            if (!this.draft.title || !this.draft.title.trim()) {
                this.notify('Judul bagan organisasi wajib diisi.', true);
                this.activeTab = 'settings';
                return;
            }

            if (hasCycleInNodes(this.draft.nodes)) {
                this.notify('Struktur tidak dapat disimpan karena ada relasi atasan yang melingkar.', true);
                return;
            }

            this.saving = true;
            this.errorMessage = '';

            try {
                const response = await fetch(`${this.endpoints.updateBase}/${this.activeChartId}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: JSON.stringify({
                        title: this.draft.title,
                        subtitle: this.draft.subtitle,
                        orientation: this.draft.orientation,
                        theme: this.draft.theme,
                        nodes: this.draft.nodes,
                    }),
                });

                const payload = await response.json();
                if (!response.ok) {
                    const firstError = payload.errors ? Object.values(payload.errors)[0]?.[0] : null;
                    throw new Error(firstError || payload.message || 'Gagal menyimpan bagan organisasi.');
                }

                const idx = this.charts.findIndex((c) => c.id === payload.chart.id);
                if (idx >= 0) {
                    this.charts.splice(idx, 1, payload.chart);
                } else {
                    this.charts.unshift(payload.chart);
                }

                this.draft = deepClone(payload.chart);
                this.dirty = false;
                this.notify(payload.message || 'Bagan organisasi berhasil disimpan.');
            } catch (error) {
                this.notify(error.message || 'Gagal menyimpan perubahan.', true);
            } finally {
                this.saving = false;
            }
        },

        async duplicateChart(chartId) {
            this.creating = true;
            this.errorMessage = '';

            try {
                const response = await fetch(`${this.endpoints.updateBase}/${chartId}/duplikat`, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                });

                const payload = await response.json();
                if (!response.ok) {
                    throw new Error(payload.message || 'Gagal menduplikasi bagan.');
                }

                this.charts.unshift(payload.chart);
                this.selectChart(payload.chart.id, { skipConfirm: true });
                this.notify(payload.message || 'Bagan berhasil diduplikasi.');
            } catch (error) {
                this.notify(error.message || 'Gagal menduplikasi bagan.', true);
            } finally {
                this.creating = false;
            }
        },

        async deleteChart(chartId) {
            const target = this.charts.find((c) => c.id === chartId);
            if (!target) {
                return;
            }

            const confirmed = window.confirm(`Hapus bagan "${target.title}"? Tindakan ini tidak dapat dibatalkan.`);
            if (!confirmed) {
                return;
            }

            this.deleting = true;
            this.errorMessage = '';

            try {
                const response = await fetch(`${this.endpoints.updateBase}/${chartId}`, {
                    method: 'DELETE',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                });

                const payload = await response.json();
                if (!response.ok) {
                    throw new Error(payload.message || 'Gagal menghapus bagan.');
                }

                this.charts = this.charts.filter((c) => c.id !== chartId);
                if (this.activeChartId === chartId) {
                    if (this.charts.length > 0) {
                        this.selectChart(this.charts[0].id, { skipConfirm: true });
                    } else {
                        this.activeChartId = null;
                        this.draft = null;
                        this.selectedNodeId = null;
                        this.dirty = false;
                    }
                }

                this.notify(payload.message || 'Bagan berhasil dihapus.');
            } catch (error) {
                this.notify(error.message || 'Gagal menghapus bagan.', true);
            } finally {
                this.deleting = false;
            }
        },

        // Export & Print
        exportSvg() {
            if (!this.draft) {
                return;
            }

            this.exportMenuOpen = false;
            const svgString = buildExportSvg({
                title: this.draft.title,
                subtitle: this.draft.subtitle,
                orientation: this.draft.orientation,
                themeKey: this.draft.theme,
                nodes: this.draft.nodes,
            });

            const blob = new Blob([svgString], { type: 'image/svg+xml;charset=utf-8' });
            this.triggerDownload(blob, `${slugifyFilename(this.draft.title)}.svg`);
            this.notify('File SVG berhasil diunduh.');
        },

        exportPng() {
            if (!this.draft) {
                return;
            }

            this.exportMenuOpen = false;
            const svgString = buildExportSvg({
                title: this.draft.title,
                subtitle: this.draft.subtitle,
                orientation: this.draft.orientation,
                themeKey: this.draft.theme,
                nodes: this.draft.nodes,
            });

            const svgBlob = new Blob([svgString], { type: 'image/svg+xml;charset=utf-8' });
            const url = URL.createObjectURL(svgBlob);
            const img = new Image();

            img.onload = () => {
                const scale = 3;
                const canvas = document.createElement('canvas');
                canvas.width = img.width * scale;
                canvas.height = img.height * scale;

                const ctx = canvas.getContext('2d');
                ctx.fillStyle = this.activeTheme.canvasBg || '#ffffff';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.scale(scale, scale);
                ctx.drawImage(img, 0, 0);

                URL.revokeObjectURL(url);

                canvas.toBlob((pngBlob) => {
                    if (!pngBlob) {
                        this.notify('Gagal membuat file PNG.', true);
                        return;
                    }
                    this.triggerDownload(pngBlob, `${slugifyFilename(this.draft.title)}.png`);
                    this.notify('File PNG kualitas cetak (3x HD) berhasil diunduh.');
                }, 'image/png');
            };

            img.onerror = () => {
                URL.revokeObjectURL(url);
                this.notify('Gagal merender gambar PNG dari SVG.', true);
            };

            img.src = url;
        },

        printChart(paperOrientation = null) {
            if (!this.draft) {
                return;
            }

            this.exportMenuOpen = false;
            const resolvedPaper =
                paperOrientation ||
                (this.a4Preview === 'portrait' ? 'portrait' : 'landscape');

            const boxW = resolvedPaper === 'portrait' ? 196 : 283;
            const boxH = resolvedPaper === 'portrait' ? 283 : 196;

            const exported = buildExportSvgData({
                title: this.draft.title,
                subtitle: this.draft.subtitle,
                orientation: this.draft.orientation,
                themeKey: this.draft.theme,
                nodes: this.draft.nodes,
            });

            const fitScale = Math.min(boxW / exported.width, boxH / exported.height);
            const renderW = (exported.width * fitScale).toFixed(2);
            const renderH = (exported.height * fitScale).toFixed(2);

            let pageStyle = document.getElementById('org-chart-page-style');
            if (!pageStyle) {
                pageStyle = document.createElement('style');
                pageStyle.id = 'org-chart-page-style';
                document.head.appendChild(pageStyle);
            }
            pageStyle.textContent = `
                @page {
                    size: A4 ${resolvedPaper};
                    margin: 6mm;
                }
                @media print {
                    #org-chart-print-area {
                        width: ${boxW}mm !important;
                        height: ${boxH}mm !important;
                    }
                    #org-chart-print-area svg {
                        width: ${renderW}mm !important;
                        height: ${renderH}mm !important;
                    }
                }
            `;

            let printArea = document.getElementById('org-chart-print-area');
            if (!printArea) {
                printArea = document.createElement('div');
                printArea.id = 'org-chart-print-area';
                document.body.appendChild(printArea);
            } else if (printArea.parentElement !== document.body) {
                document.body.appendChild(printArea);
            }

            printArea.innerHTML = exported.svg;

            window.print();
        },

        exportJson() {
            if (!this.draft) {
                return;
            }

            this.exportMenuOpen = false;
            const payload = {
                title: this.draft.title,
                subtitle: this.draft.subtitle || '',
                orientation: this.draft.orientation || 'hybrid-a4',
                theme: this.draft.theme || 'ttdk-teal',
                exported_at: new Date().toISOString(),
                nodes: this.draft.nodes,
            };

            const blob = new Blob([JSON.stringify(payload, null, 2)], { type: 'application/json;charset=utf-8' });
            this.triggerDownload(blob, `${slugifyFilename(this.draft.title)}.json`);
            this.notify('Data struktur JSON berhasil diekspor.');
        },

        triggerDownload(blob, filename) {
            const url = URL.createObjectURL(blob);
            const anchor = document.createElement('a');
            anchor.href = url;
            anchor.download = filename;
            document.body.appendChild(anchor);
            anchor.click();
            anchor.remove();
            window.setTimeout(() => URL.revokeObjectURL(url), 1000);
        },

        // Import JSON
        openImportModal() {
            this.importError = '';
            this.importPreview = null;
            this.importMode = 'new';
            this.importModalOpen = true;
        },

        handleImportFile(event) {
            const file = event.target.files?.[0];
            this.importError = '';
            this.importPreview = null;

            if (!file) {
                return;
            }

            const reader = new FileReader();
            reader.onload = () => {
                try {
                    const parsed = JSON.parse(String(reader.result || ''));
                    if (!parsed || typeof parsed !== 'object' || !Array.isArray(parsed.nodes) || parsed.nodes.length === 0) {
                        throw new Error('Format JSON tidak valid. Pastikan file memiliki array "nodes" minimal 1 item.');
                    }

                    const normalized = parsed.nodes.map((item, idx) => {
                        if (!item || typeof item !== 'object' || !item.id || !item.title) {
                            throw new Error(`Node ke-${idx + 1} wajib memiliki "id" dan "title".`);
                        }

                        return {
                            id: String(item.id).trim(),
                            parent_id: item.parent_id ? String(item.parent_id).trim() : null,
                            title: String(item.title).trim(),
                            name: item.name ? String(item.name).trim() : '',
                            subtitle: item.subtitle ? String(item.subtitle).trim() : '',
                            badge: item.badge ? String(item.badge).trim() : '',
                            accent: ACCENT_OPTIONS.some((a) => a.value === item.accent) ? item.accent : 'brand',
                            collapsed: Boolean(item.collapsed),
                            order: Number.isFinite(Number(item.order)) ? Number(item.order) : idx,
                        };
                    });

                    if (hasCycleInNodes(normalized)) {
                        throw new Error('Struktur JSON memiliki relasi atasan yang melingkar.');
                    }

                    this.importPreview = {
                        title: String(parsed.title || file.name.replace(/\.json$/i, '') || 'Bagan Hasil Import').trim(),
                        subtitle: String(parsed.subtitle || '').trim(),
                        orientation: ['hybrid-a4', 'vertical', 'horizontal'].includes(parsed.orientation)
                            ? parsed.orientation
                            : 'hybrid-a4',
                        theme: THEMES[parsed.theme] ? parsed.theme : 'ttdk-teal',
                        nodes: normalized,
                    };
                } catch (error) {
                    this.importError = error.message || 'File JSON tidak dapat dibaca.';
                }
            };

            reader.readAsText(file);
        },

        async confirmImport() {
            if (!this.importPreview) {
                return;
            }

            if (this.importMode === 'replace' && this.draft) {
                this.pushHistory();
                this.draft.title = this.importPreview.title;
                this.draft.subtitle = this.importPreview.subtitle;
                this.draft.orientation = this.importPreview.orientation;
                this.draft.theme = this.importPreview.theme;
                this.draft.nodes = deepClone(this.importPreview.nodes);
                this.selectedNodeId = this.draft.nodes[0]?.id || null;
                this.importModalOpen = false;
                this.notify('Struktur JSON diterapkan ke bagan aktif. Klik Simpan untuk menyimpan ke database.');
                this.$nextTick(() => this.fitToView());
                return;
            }

            this.creating = true;
            try {
                const response = await fetch(this.endpoints.store, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: JSON.stringify(this.importPreview),
                });

                const payload = await response.json();
                if (!response.ok) {
                    throw new Error(payload.message || 'Gagal mengimpor bagan organisasi.');
                }

                this.charts.unshift(payload.chart);
                this.importModalOpen = false;
                this.selectChart(payload.chart.id, { skipConfirm: true });
                this.notify('Bagan organisasi berhasil diimpor sebagai bagan baru.');
            } catch (error) {
                this.importError = error.message || 'Gagal mengimpor JSON.';
            } finally {
                this.creating = false;
            }
        },
    };
};
