#!/usr/bin/env python3
"""Builds the brand logo files (dev-only; outputs are committed, the script never ships).

The mark: a rounded tile in the brand teal holding a clock whose hands stand at about
10:10 and read as a check mark (hours counted, pay checked). The wordmark is Poppins
SemiBold, set as outlines so the files look the same anywhere (no font needed): the first
word in ink, the rest in teal. Colours are the design tokens (01-tokens.css).

Usage: PYTHONPATH=<dir with fonttools, brotli, uharfbuzz> python3 bin/build-brand.py
       (pip install --target <dir> fonttools brotli uharfbuzz)
Then: node bin/build-brand-png.cjs  (PNG icons and the social image from these SVGs)

Output: wp-content/themes/timetools-theme/assets/images/brand/
  logo.svg / logo-dark.svg   horizontal logo for light / dark backgrounds
  mark.svg / mark-dark.svg   the mark alone
  favicon.svg                browser-tab icon
"""
import io
import math
import os

import uharfbuzz as hb
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.ttLib import TTFont

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
THEME = os.path.join(ROOT, 'wp-content', 'themes', 'timetools-theme')
FONT = os.path.join(THEME, 'assets', 'fonts', 'poppins-latin-600-normal.woff2')
OUT = os.path.join(THEME, 'assets', 'images', 'brand')

# Brand words: first in ink, second in teal. Display name "ClockMyPay".
WORDS = ('Clock', 'MyPay')

# Design tokens: light and dark values.
LIGHT = {'tile': '#0f766e', 'on': '#ffffff', 'ink': '#0f172a', 'accent': '#0f766e'}
DARK = {'tile': '#5eead4', 'on': '#042f2e', 'ink': '#f1f5f9', 'accent': '#5eead4'}

# Mark geometry on a 48-unit grid.
SIZE = 48
CX, CY = 23.0, 25.0   # clock centre: a little left and low, to balance the long hand
RING_R = 14.25
RING_W = 3.0
HAND_W = 3.5
HOUR = (-50, 6.5)    # angle from 12 o'clock (degrees, clockwise), length
MINUTE = (50, 17.0)   # runs out through a gap in the ring
GAP = 40              # ring gap around the minute hand (degrees)


def hand_end(angle, length):
	a = math.radians(angle)
	return CX + length * math.sin(a), CY - length * math.cos(a)


def mark_shapes(tile_fill, line, *, radius=11.0, full_bleed=False):
	"""SVG elements of the mark in a 0 0 48 48 box (no <svg> wrapper)."""
	hx, hy = hand_end(*HOUR)
	mx, my = hand_end(*MINUTE)
	rx = 0 if full_bleed else radius
	# Ring as an arc that leaves a gap where the minute hand breaks out of the clock.
	a0 = math.radians(MINUTE[0] + GAP / 2)
	a1 = math.radians(MINUTE[0] - GAP / 2 + 360)
	sx, sy = CX + RING_R * math.sin(a0), CY - RING_R * math.cos(a0)
	ex, ey = CX + RING_R * math.sin(a1), CY - RING_R * math.cos(a1)
	return (
		f'<rect width="{SIZE}" height="{SIZE}" rx="{rx}" fill="{tile_fill}"/>'
		f'<path d="M{sx:.2f} {sy:.2f}A{RING_R} {RING_R} 0 1 1 {ex:.2f} {ey:.2f}" fill="none" stroke="{line}" '
		f'stroke-width="{RING_W}" stroke-linecap="round"/>'
		f'<path d="M{hx:.2f} {hy:.2f}L{CX} {CY}L{mx:.2f} {my:.2f}" fill="none" stroke="{line}" '
		f'stroke-width="{HAND_W}" stroke-linecap="round" stroke-linejoin="round"/>'
	)


def shape_text(text, size, tracking_em, x0, baseline, font, face):
	"""Returns (svg path data, advance) for text set in Poppins at `size` units."""
	buf = hb.Buffer()
	buf.add_str(text)
	buf.guess_segment_properties()
	hb_font = hb.Font(face)
	hb.shape(hb_font, buf, {'kern': True, 'liga': True})
	upm = font['head'].unitsPerEm
	scale = size / upm
	glyphs = font.getGlyphSet()
	order = font.getGlyphOrder()
	pen = SVGPathPen(glyphs, ntos=lambda v: ('%.2f' % v).rstrip('0').rstrip('.'))
	x = 0.0
	for info, pos in zip(buf.glyph_infos, buf.glyph_positions):
		name = order[info.codepoint]
		tp = TransformPen(pen, (scale, 0, 0, -scale, x0 + (x + pos.x_offset) * scale, baseline))
		glyphs[name].draw(tp)
		x += pos.x_advance + tracking_em * upm
	return pen.getCommands(), (x - tracking_em * upm) * scale


def build():
	os.makedirs(OUT, exist_ok=True)
	font = TTFont(FONT)
	data = io.BytesIO()
	font.flavor = None
	font.save(data)
	face = hb.Face(data.getvalue())

	# Wordmark sized to the mark: cap height about 40% of the mark, optically centred.
	size = 25.0
	gap = 10.0
	tracking = -0.01
	cap = font['OS/2'].sCapHeight * size / font['head'].unitsPerEm
	baseline = SIZE / 2 + cap / 2
	x = SIZE + gap
	d1, w1 = shape_text(WORDS[0], size, tracking, x, baseline, font, face)
	d2, w2 = shape_text(WORDS[1], size, tracking, x + w1 + tracking * size, baseline, font, face)
	width = math.ceil(x + w1 + w2 + 1)

	def logo(colors):
		return (
			f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {width} {SIZE}" width="{width * 4}" height="{SIZE * 4}" role="img" aria-label="{"".join(WORDS)}">'
			f'<title>{"".join(WORDS)}</title>'
			+ mark_shapes(colors['tile'], colors['on'])
			+ f'<path d="{d1}" fill="{colors["ink"]}"/><path d="{d2}" fill="{colors["accent"]}"/></svg>\n'
		)

	def mark(colors):
		return (
			f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {SIZE} {SIZE}" width="512" height="512" role="img" aria-label="{"".join(WORDS)}">'
			+ mark_shapes(colors['tile'], colors['on']) + '</svg>\n'
		)

	files = {
		'logo.svg': logo(LIGHT),
		'logo-dark.svg': logo(DARK),
		'mark.svg': mark(LIGHT),
		'mark-dark.svg': mark(DARK),
		# The tile carries its own background, so one favicon reads on light and dark tabs.
		'favicon.svg': mark(LIGHT),
	}
	for name, svg in files.items():
		with open(os.path.join(OUT, name), 'w', encoding='utf-8') as fh:
			fh.write(svg)

	print('Wrote', ', '.join(sorted(files)), 'to', os.path.relpath(OUT, ROOT), f'(logo {width}x{SIZE})')


if __name__ == '__main__':
	build()
