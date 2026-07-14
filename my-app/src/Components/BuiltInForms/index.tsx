import React, { useEffect, useRef, useState } from 'react';
import axios from 'axios';
import {
  Box, Typography, Button, Table, TableBody, TableCell,
  TableContainer, TableHead, TableRow, Paper, TextField,
  Switch, IconButton, Select, MenuItem, FormControl,
  Dialog, DialogTitle, DialogContent, DialogActions,
  Chip, Tabs, Tab, Divider, Tooltip, Snackbar, Alert, Grid,
  InputBase, Accordion, AccordionSummary, AccordionDetails,
  Slider
} from '@mui/material';
import ExpandMoreIcon from '@mui/icons-material/ExpandMore';
import EditIcon from '@mui/icons-material/Edit';
import ArrowUpwardIcon from '@mui/icons-material/ArrowUpward';
import ArrowDownwardIcon from '@mui/icons-material/ArrowDownward';
import DeleteIcon from '@mui/icons-material/Delete';
import AddIcon from '@mui/icons-material/Add';
import SaveIcon from '@mui/icons-material/Save';
import CancelIcon from '@mui/icons-material/Cancel';
import LockIcon from '@mui/icons-material/Lock';
import AccountTreeIcon from '@mui/icons-material/AccountTree';
import HighlightAltIcon from '@mui/icons-material/HighlightAlt';
import LabelIcon from '@mui/icons-material/Label';
import InputIcon from '@mui/icons-material/Input';
import FolderIcon from '@mui/icons-material/Folder';
import TuneIcon from '@mui/icons-material/Tune';
import CloseIcon from '@mui/icons-material/Close';
import LayersIcon from '@mui/icons-material/Layers';
import AutoAwesomeIcon from '@mui/icons-material/AutoAwesome';

declare const smack_ccp_data: { ajax_url: string; nonce: string } | undefined;

const FIELD_TYPES = ['text', 'email', 'number', 'tel', 'textarea', 'select', 'radio', 'checkbox', 'date', 'file', 'password', 'url'];
const FONT_FAMILIES = ['inherit', 'Arial', 'Georgia', 'Verdana', 'Roboto', 'Open Sans', 'Lato', 'Poppins', 'Inter', 'monospace'];
const BORDER_STYLES = ['solid', 'dashed', 'dotted', 'none', 'double', 'groove', 'ridge'];
const FONT_WEIGHTS = ['normal', 'bold', '100', '200', '300', '400', '500', '600', '700', '800', '900'];

const emptyField = () => ({
  name: '',
  label: '',
  type: 'text',
  placeholder: '',
  required: false,
  mandatory: false,
  options: '',
  default_value: '',
  width: '100%',
  wrapper_style: {},
  label_style: {},
  input_style: {}
});

const defaultSettings = () => ({
  header_title: '',
  header_desc: '',
  theme_color: '#6c5ce7',
  submit_button_text: 'Submit',
  submit_button_loading_text: 'Submitting...',
  submit_button_loading_indicator: 'spinner',
  submit_button_loading_gif_url: '',
  form_action: '',
  after_submit: 'replace',
  success_message: 'Thank you for your submission!',
  redirect_url: '',
  popup_title: 'Success!',
  thankyou_content: '<h2 style="margin:0 0 12px">Thank you! 🎉</h2><p style="margin:0;color:#555">Your submission has been received.</p>',
  thankyou_text_align: 'center',
  thankyou_padding: '48px 32px',
  thankyou_color: '#1a1a1a',
  thankyou_bg: '#f4f3ff',
  thankyou_font_size: '16px',
  thankyou_border_radius: '12px',
  form_container_style: {},
  submit_button_style: {}
});

function hexToRgba(hex: string, alpha: number) {
  if (!hex) return '';
  hex = hex.replace('#', '');
  if (hex.length === 3) {
    hex = hex[0] + hex[0] + hex[1] + hex[1] + hex[2] + hex[2];
  }
  const r = parseInt(hex.substring(0, 2), 16) || 0;
  const g = parseInt(hex.substring(2, 4), 16) || 0;
  const b = parseInt(hex.substring(4, 6), 16) || 0;
  return `rgba(${r}, ${g}, ${b}, ${alpha})`;
}

function rgbaToHexAndAlpha(rgbaString: string) {
  if (!rgbaString || !rgbaString.startsWith('rgba')) {
    return { hex: rgbaString || '#ffffff', alpha: 1 };
  }
  const parts = rgbaString.match(/[\d.]+/g);
  if (!parts || parts.length < 4) return { hex: '#ffffff', alpha: 1 };
  const r = parseInt(parts[0], 10);
  const g = parseInt(parts[1], 10);
  const b = parseInt(parts[2], 10);
  const alpha = parseFloat(parts[3]);
  const toHex = (c: number) => {
    const h = c.toString(16);
    return h.length === 1 ? '0' + h : h;
  };
  return { hex: `#${toHex(r)}${toHex(g)}${toHex(b)}`, alpha };
}

function styleObj(style: any = {}) {
  const output: any = {};
  const mappings = {
    padding: 'padding',
    margin: 'margin',
    fontFamily: 'fontFamily',
    fontSize: 'fontSize',
    fontWeight: 'fontWeight',
    lineHeight: 'lineHeight',
    letterSpacing: 'letterSpacing',
    color: 'color',
    backgroundColor: 'backgroundColor',
    textAlign: 'textAlign',
    borderRadius: 'borderRadius',
    width: 'width',
    height: 'height',
    display: 'display',
    flexDirection: 'flexDirection',
    justifyContent: 'justifyContent',
    alignItems: 'alignItems',
    alignContent: 'alignContent',
    flexWrap: 'flexWrap',
    gap: 'gap'
  };
  Object.keys(mappings).forEach(k => {
    if (style[k] !== undefined && style[k] !== '') {
      output[k] = style[k];
    }
  });
  if (style.borderWidth || style.borderStyle || style.borderColor) {
    const bw = style.borderWidth || '1px';
    const bs = style.borderStyle || 'solid';
    const bc = style.borderColor || '#ddd';
    output.border = `${bw} ${bs} ${bc}`;
  }
  return output;
}

interface StyleEditorProps {
  label: string;
  style: any;
  onChange: (newStyle: any) => void;
  showLayoutControls?: boolean;
  textLabel?: string;
  onTextLabelChange?: (val: string) => void;
}

function ElementStyleEditor({ label, style = {}, onChange, showLayoutControls = false, textLabel, onTextLabelChange }: StyleEditorProps) {
  const updateStyleProp = (prop: string, val: string) => {
    onChange({ ...style, [prop]: val });
  };

  const bgStyle = style.backgroundColor || '';
  const isBgTransparent = bgStyle === 'transparent';
  const parsedBg = rgbaToHexAndAlpha(bgStyle);

  const handleBgColorChange = (hex: string) => {
    const alpha = isBgTransparent ? 0.5 : parsedBg.alpha;
    const newBg = hexToRgba(hex, alpha);
    onChange({ ...style, backgroundColor: newBg });
  };

  const handleBgTransparencyToggle = (e: any) => {
    const checked = e.target.checked;
    if (checked) {
      onChange({ ...style, backgroundColor: 'transparent' });
    } else {
      onChange({ ...style, backgroundColor: hexToRgba(parsedBg.hex, 1) });
    }
  };

  const handleBgOpacityChange = (e: any, val: any) => {
    const newBg = hexToRgba(parsedBg.hex, val);
    onChange({ ...style, backgroundColor: newBg });
  };

  return (
    <Accordion defaultExpanded sx={{ mb: 1, border: '1px solid #e0e0e0', borderRadius: 2 }}>
      <AccordionSummary expandIcon={<ExpandMoreIcon />}>
        <Typography sx={{ fontSize: 13, fontWeight: 700, color: '#6c5ce7' }}>{label} Settings</Typography>
      </AccordionSummary>
      <AccordionDetails sx={{ pt: 0 }}>
        <Grid container spacing={1.5}>
          {/* Editable Text Content */}
          {textLabel !== undefined && onTextLabelChange && (
            <Grid size={{ xs: 12 }}>
              <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Edit Text Content</Typography>
              <TextField
                value={textLabel}
                size="small"
                fullWidth
                onChange={(e) => onTextLabelChange(e.target.value)}
                sx={{ mb: 1, '& .MuiInputBase-root': { height: 35 } }}
                inputProps={{ style: { fontSize: 12 } }}
              />
            </Grid>
          )}

          {/* Typography */}
          <Grid size={{ xs: 6 }}>
            <FormControl fullWidth size="small">
              <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Font Family</Typography>
              <Select value={style.fontFamily || 'inherit'} onChange={(e) => updateStyleProp('fontFamily', e.target.value)} sx={{ fontSize: 12, height: 35 }}>
                {FONT_FAMILIES.map(f => <MenuItem key={f} value={f} sx={{ fontSize: 12 }}>{f}</MenuItem>)}
              </Select>
            </FormControl>
          </Grid>
          <Grid size={{ xs: 6 }}>
            <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Font Size</Typography>
            <TextField value={style.fontSize || ''} size="small" fullWidth placeholder="e.g. 14px"
              onChange={(e) => updateStyleProp('fontSize', e.target.value)} sx={{ '& .MuiInputBase-root': { height: 35 } }} inputProps={{ style: { fontSize: 12 } }} />
          </Grid>
          <Grid size={{ xs: 6 }}>
            <FormControl fullWidth size="small">
              <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Font Weight</Typography>
              <Select value={style.fontWeight || 'normal'} onChange={(e) => updateStyleProp('fontWeight', e.target.value)} sx={{ fontSize: 12, height: 35 }}>
                {FONT_WEIGHTS.map(w => <MenuItem key={w} value={w} sx={{ fontSize: 12 }}>{w}</MenuItem>)}
              </Select>
            </FormControl>
          </Grid>
          <Grid size={{ xs: 6 }}>
            <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Line Height</Typography>
            <TextField value={style.lineHeight || ''} size="small" fullWidth placeholder="e.g. 1.5"
              onChange={(e) => updateStyleProp('lineHeight', e.target.value)} sx={{ '& .MuiInputBase-root': { height: 35 } }} inputProps={{ style: { fontSize: 12 } }} />
          </Grid>
          <Grid size={{ xs: 6 }}>
            <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Letter Spacing</Typography>
            <TextField value={style.letterSpacing || ''} size="small" fullWidth placeholder="e.g. 0.5px"
              onChange={(e) => updateStyleProp('letterSpacing', e.target.value)} sx={{ '& .MuiInputBase-root': { height: 35 } }} inputProps={{ style: { fontSize: 12 } }} />
          </Grid>
          <Grid size={{ xs: 6 }}>
            <FormControl fullWidth size="small">
              <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Text Alignment</Typography>
              <Select value={style.textAlign || 'left'} onChange={(e) => updateStyleProp('textAlign', e.target.value)} sx={{ fontSize: 12, height: 35 }}>
                {['left', 'center', 'right', 'justify'].map(a => <MenuItem key={a} value={a} sx={{ fontSize: 12 }}>{a}</MenuItem>)}
              </Select>
            </FormControl>
          </Grid>

          {/* Spacing & Dimensions */}
          <Grid size={{ xs: 6 }}>
            <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Padding</Typography>
            <TextField value={style.padding || ''} size="small" fullWidth placeholder="e.g. 8px 12px"
              onChange={(e) => updateStyleProp('padding', e.target.value)} sx={{ '& .MuiInputBase-root': { height: 35 } }} inputProps={{ style: { fontSize: 12 } }} />
          </Grid>
          <Grid size={{ xs: 6 }}>
            <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Margin</Typography>
            <TextField value={style.margin || ''} size="small" fullWidth placeholder="e.g. 0 0 10px"
              onChange={(e) => updateStyleProp('margin', e.target.value)} sx={{ '& .MuiInputBase-root': { height: 35 } }} inputProps={{ style: { fontSize: 12 } }} />
          </Grid>
          <Grid size={{ xs: 6 }}>
            <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Width</Typography>
            <TextField value={style.width || ''} size="small" fullWidth placeholder="e.g. 100% or 200px"
              onChange={(e) => updateStyleProp('width', e.target.value)} sx={{ '& .MuiInputBase-root': { height: 35 } }} inputProps={{ style: { fontSize: 12 } }} />
          </Grid>
          <Grid size={{ xs: 6 }}>
            <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Height</Typography>
            <TextField value={style.height || ''} size="small" fullWidth placeholder="e.g. 40px"
              onChange={(e) => updateStyleProp('height', e.target.value)} sx={{ '& .MuiInputBase-root': { height: 35 } }} inputProps={{ style: { fontSize: 12 } }} />
          </Grid>

          {/* Colors & Transparency */}
          <Grid size={{ xs: 6 }}>
            <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Text Color</Typography>
            <Box sx={{ display: 'flex', gap: 0.5, alignItems: 'center' }}>
              <TextField type="color" value={style.color || '#333333'} size="small"
                onChange={(e) => updateStyleProp('color', e.target.value)} sx={{ width: 40, '& .MuiInputBase-root': { height: 35 }, '& input': { p: 0.5, height: '100%', boxSizing: 'border-box' } }} />
              <TextField value={style.color || ''} size="small" placeholder="#333" fullWidth
                onChange={(e) => updateStyleProp('color', e.target.value)} sx={{ '& .MuiInputBase-root': { height: 35 } }} inputProps={{ style: { fontSize: 11 } }} />
            </Box>
          </Grid>
          <Grid size={{ xs: 6 }}>
            <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>BG Color</Typography>
            <Box sx={{ display: 'flex', gap: 0.5, alignItems: 'center' }}>
              <TextField type="color" value={isBgTransparent ? '#ffffff' : parsedBg.hex} size="small" disabled={isBgTransparent}
                onChange={(e) => handleBgColorChange(e.target.value)} sx={{ width: 40, '& .MuiInputBase-root': { height: 35 }, '& input': { p: 0.5, height: '100%', boxSizing: 'border-box' } }} />
              <TextField value={isBgTransparent ? 'Transparent' : parsedBg.hex} size="small" disabled={isBgTransparent} placeholder="#fff" fullWidth
                onChange={(e) => handleBgColorChange(e.target.value)} sx={{ '& .MuiInputBase-root': { height: 35 } }} inputProps={{ style: { fontSize: 11 } }} />
            </Box>
          </Grid>

          <Grid size={{ xs: 12 }}>
            <Box sx={{ border: '1px solid #f0f0f0', p: 1, borderRadius: 1.5, bg: '#fafafa' }}>
              <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', mb: 0.5 }}>
                <Typography sx={{ fontSize: 11, fontWeight: 600 }}>Background Transparency</Typography>
                <Switch
                  size="small"
                  checked={isBgTransparent}
                  onChange={handleBgTransparencyToggle}
                  sx={{
                    '& .MuiSwitch-switchBase.Mui-checked': { color: '#3858e9' },
                    '& .MuiSwitch-switchBase.Mui-checked + .MuiSwitch-track': { backgroundColor: '#3858e9' }
                  }}
                />
              </Box>
              {!isBgTransparent && (
                <Box sx={{ px: 1 }}>
                  <Typography sx={{ fontSize: 10, color: '#666' }}>Opacity: {Math.round(parsedBg.alpha * 100)}%</Typography>
                  <Slider size="small" value={parsedBg.alpha} min={0} max={1} step={0.05} onChange={handleBgOpacityChange} />
                </Box>
              )}
            </Box>
          </Grid>

          {/* Borders */}
          <Grid size={{ xs: 4 }}>
            <Typography sx={{ fontSize: 10, mb: 0.5, fontWeight: 600 }}>Border Width</Typography>
            <TextField value={style.borderWidth || ''} size="small" fullWidth placeholder="e.g. 1px"
              onChange={(e) => updateStyleProp('borderWidth', e.target.value)} sx={{ '& .MuiInputBase-root': { height: 35 } }} inputProps={{ style: { fontSize: 11 } }} />
          </Grid>
          <Grid size={{ xs: 4 }}>
            <FormControl fullWidth size="small">
              <Typography sx={{ fontSize: 10, mb: 0.5, fontWeight: 600 }}>Border Style</Typography>
              <Select value={style.borderStyle || 'solid'} onChange={(e) => updateStyleProp('borderStyle', e.target.value)} sx={{ fontSize: 11, height: 35 }}>
                {BORDER_STYLES.map(b => <MenuItem key={b} value={b} sx={{ fontSize: 11 }}>{b}</MenuItem>)}
              </Select>
            </FormControl>
          </Grid>
          <Grid size={{ xs: 4 }}>
            <Typography sx={{ fontSize: 10, mb: 0.5, fontWeight: 600 }}>Border Radius</Typography>
            <TextField value={style.borderRadius || ''} size="small" fullWidth placeholder="e.g. 4px"
              onChange={(e) => updateStyleProp('borderRadius', e.target.value)} sx={{ '& .MuiInputBase-root': { height: 35 } }} inputProps={{ style: { fontSize: 11 } }} />
          </Grid>
          <Grid size={{ xs: 12 }}>
            <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Border Color</Typography>
            <Box sx={{ display: 'flex', gap: 0.5, alignItems: 'center' }}>
              <TextField type="color" value={style.borderColor || '#dddddd'} size="small"
                onChange={(e) => updateStyleProp('borderColor', e.target.value)} sx={{ width: 40, '& .MuiInputBase-root': { height: 35 }, '& input': { p: 0.5, height: '100%', boxSizing: 'border-box' } }} />
              <TextField value={style.borderColor || ''} size="small" placeholder="#ddd" fullWidth
                onChange={(e) => updateStyleProp('borderColor', e.target.value)} sx={{ '& .MuiInputBase-root': { height: 35 } }} inputProps={{ style: { fontSize: 11 } }} />
            </Box>
          </Grid>

          {/* Layout & Flex Controls if requested */}
          {showLayoutControls && (
            <>
              <Grid size={{ xs: 12 }}><Divider sx={{ my: 1 }}><Chip label="Layout / Flex Settings" size="small" sx={{ fontSize: 10 }} /></Divider></Grid>
              <Grid size={{ xs: 6 }}>
                <FormControl fullWidth size="small">
                  <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Display</Typography>
                  <Select value={style.display || 'block'} onChange={(e) => updateStyleProp('display', e.target.value)} sx={{ fontSize: 12, height: 35 }}>
                    {['block', 'inline', 'inline-block', 'flex', 'grid', 'none'].map(d => <MenuItem key={d} value={d} sx={{ fontSize: 12 }}>{d}</MenuItem>)}
                  </Select>
                </FormControl>
              </Grid>

              {style.display === 'flex' && (
                <>
                  <Grid size={{ xs: 6 }}>
                    <FormControl fullWidth size="small">
                      <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Flex Direction</Typography>
                      <Select value={style.flexDirection || 'row'} onChange={(e) => updateStyleProp('flexDirection', e.target.value)} sx={{ fontSize: 12, height: 35 }}>
                        {['row', 'row-reverse', 'column', 'column-reverse'].map(d => <MenuItem key={d} value={d} sx={{ fontSize: 12 }}>{d}</MenuItem>)}
                      </Select>
                    </FormControl>
                  </Grid>
                  <Grid size={{ xs: 6 }}>
                    <FormControl fullWidth size="small">
                      <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Justify Content</Typography>
                      <Select value={style.justifyContent || 'flex-start'} onChange={(e) => updateStyleProp('justifyContent', e.target.value)} sx={{ fontSize: 12, height: 35 }}>
                        {['flex-start', 'flex-end', 'center', 'space-between', 'space-around', 'space-evenly'].map(j => <MenuItem key={j} value={j} sx={{ fontSize: 12 }}>{j}</MenuItem>)}
                      </Select>
                    </FormControl>
                  </Grid>
                  <Grid size={{ xs: 6 }}>
                    <FormControl fullWidth size="small">
                      <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Align Items</Typography>
                      <Select value={style.alignItems || 'stretch'} onChange={(e) => updateStyleProp('alignItems', e.target.value)} sx={{ fontSize: 12, height: 35 }}>
                        {['flex-start', 'flex-end', 'center', 'baseline', 'stretch'].map(a => <MenuItem key={a} value={a} sx={{ fontSize: 12 }}>{a}</MenuItem>)}
                      </Select>
                    </FormControl>
                  </Grid>
                  <Grid size={{ xs: 6 }}>
                    <FormControl fullWidth size="small">
                      <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Align Content</Typography>
                      <Select value={style.alignContent || 'stretch'} onChange={(e) => updateStyleProp('alignContent', e.target.value)} sx={{ fontSize: 12, height: 35 }}>
                        {['flex-start', 'flex-end', 'center', 'space-between', 'space-around', 'stretch'].map(a => <MenuItem key={a} value={a} sx={{ fontSize: 12 }}>{a}</MenuItem>)}
                      </Select>
                    </FormControl>
                  </Grid>
                  <Grid size={{ xs: 6 }}>
                    <FormControl fullWidth size="small">
                      <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Flex Wrap</Typography>
                      <Select value={style.flexWrap || 'nowrap'} onChange={(e) => updateStyleProp('flexWrap', e.target.value)} sx={{ fontSize: 12, height: 35 }}>
                        {['nowrap', 'wrap', 'wrap-reverse'].map(w => <MenuItem key={w} value={w} sx={{ fontSize: 12 }}>{w}</MenuItem>)}
                      </Select>
                    </FormControl>
                  </Grid>
                  <Grid size={{ xs: 6 }}>
                    <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Gap</Typography>
                    <TextField value={style.gap || ''} size="small" fullWidth placeholder="e.g. 10px"
                      onChange={(e) => updateStyleProp('gap', e.target.value)} sx={{ '& .MuiInputBase-root': { height: 35 } }} inputProps={{ style: { fontSize: 12 } }} />
                  </Grid>
                </>
              )}
            </>
          )}
        </Grid>
      </AccordionDetails>
    </Accordion>
  );
}

interface StructurePanelProps {
  fields: any[];
  selectedId: string | null;
  onSelect: (id: string | null) => void;
  hoverId: string | null;
  onHover: (id: string | null) => void;
  onMoveUp: (index: number) => void;
  onMoveDown: (index: number) => void;
  onClose: () => void;
}

function StructurePanel({ fields, selectedId, onSelect, hoverId, onHover, onMoveUp, onMoveDown, onClose }: StructurePanelProps) {
  const [collapsed, setCollapsed] = useState<Record<string, boolean>>({});

  // Draggable state matching Elementor Navigator styling
  const [position, setPosition] = useState({ x: 0, y: 0 });
  const dragStart = useRef({ x: 0, y: 0 });
  const isDragging = useRef(false);

  const handleMouseDown = (e: React.MouseEvent) => {
    const target = e.target as HTMLElement;
    if (target.closest('.drag-header')) {
      isDragging.current = true;
      dragStart.current = { x: e.clientX - position.x, y: e.clientY - position.y };
    }
  };

  useEffect(() => {
    const handleMouseMove = (e: MouseEvent) => {
      if (!isDragging.current) return;
      setPosition({
        x: e.clientX - dragStart.current.x,
        y: e.clientY - dragStart.current.y
      });
    };
    const handleMouseUp = () => {
      isDragging.current = false;
    };
    window.addEventListener('mousemove', handleMouseMove);
    window.addEventListener('mouseup', handleMouseUp);
    return () => {
      window.removeEventListener('mousemove', handleMouseMove);
      window.removeEventListener('mouseup', handleMouseUp);
    };
  }, [position]);

  const toggleCollapse = (id: string, e: any) => {
    e.stopPropagation();
    setCollapsed(prev => ({ ...prev, [id]: !prev[id] }));
  };

  return (
    <Paper
      onMouseDown={handleMouseDown}
      sx={{
        position: 'absolute',
        top: 60,
        right: 20,
        width: 270,
        zIndex: 1000,
        bgcolor: '#ffffff',
        border: '1px solid #ddd',
        borderRadius: 2,
        boxShadow: '0 4px 20px rgba(0,0,0,0.15)',
        overflow: 'hidden',
        transform: `translate(${position.x}px, ${position.y}px)`,
        cursor: isDragging.current ? 'grabbing' : 'default',
        userSelect: 'none'
      }}
    >
      {/* Elementor Structure Header */}
      <Box
        className="drag-header"
        sx={{
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between',
          px: 1.5,
          py: 1,
          borderBottom: '1px solid #eee',
          bgcolor: '#fcfcfc',
          cursor: 'grab'
        }}
      >
        <Box sx={{ display: 'flex', alignItems: 'center', gap: 1 }}>
          <IconButton size="small" sx={{ p: 0.2 }}>
            <LayersIcon sx={{ fontSize: 15, color: '#666' }} />
          </IconButton>
          <AutoAwesomeIcon sx={{ fontSize: 14, color: '#9b59b6' }} />
          <Typography sx={{ fontSize: 11, fontWeight: 700, color: '#444', fontFamily: 'inherit' }}>Structure</Typography>
        </Box>
        <IconButton size="small" onClick={onClose} sx={{ p: 0.2 }}>
          <CloseIcon sx={{ fontSize: 15 }} />
        </IconButton>
      </Box>

      {/* Navigator Tree */}
      <Box sx={{ p: 1, maxHeight: 320, overflowY: 'auto' }}>
        {/* Form Root */}
        <Box sx={{
          display: 'flex', flexDirection: 'column',
          bgcolor: selectedId === 'form-container' ? '#f3f0ff' : 'transparent',
          borderLeft: hoverId === 'form-container' ? '3px solid #6c5ce7' : '3px solid transparent',
          p: 0.5, borderRadius: 1, mb: 0.5
        }}
          onClick={() => onSelect('form-container')}
          onMouseEnter={() => onHover('form-container')}
          onMouseLeave={() => onHover(null)}>
          <Box sx={{ display: 'flex', alignItems: 'center', gap: 0.5, cursor: 'pointer' }}>
            <IconButton size="small" onClick={(e) => toggleCollapse('form-root', e)} sx={{ p: 0.2 }}>
              <ExpandMoreIcon sx={{ fontSize: 13, transform: collapsed['form-root'] ? 'rotate(-90deg)' : 'none', transition: '0.2s' }} />
            </IconButton>
            <FolderIcon sx={{ fontSize: 14, color: '#6c5ce7' }} />
            <Typography sx={{ fontSize: 11, fontWeight: 600 }}>Form Container</Typography>
          </Box>

          {!collapsed['form-root'] && (
            <Box sx={{ pl: 2, display: 'flex', flexDirection: 'column', gap: 0.2, mt: 0.5 }}>
              {fields.map((f, idx) => {
                const wrapId = `wrapper-${idx}`;
                const labelId = `label-${idx}`;
                const inputId = `input-${idx}`;
                const isCollapsed = collapsed[wrapId];

                return (
                  <Box key={idx} sx={{
                    display: 'flex', flexDirection: 'column',
                    bgcolor: selectedId === wrapId ? '#f3f0ff' : 'transparent',
                    borderLeft: hoverId === wrapId ? '3px solid #ff9f43' : '3px solid transparent',
                    p: 0.4, borderRadius: 1
                  }}
                    onClick={(e) => { e.stopPropagation(); onSelect(wrapId); }}
                    onMouseEnter={() => onHover(wrapId)}
                    onMouseLeave={() => onHover(null)}>
                    <Box sx={{ display: 'flex', alignItems: 'center', justifyContents: 'space-between', cursor: 'pointer' }}>
                      <Box sx={{ display: 'flex', alignItems: 'center', gap: 0.5, width: '100%', justifyContent: 'space-between' }}>
                        <Box sx={{ display: 'flex', alignItems: 'center', gap: 0.5 }}>
                          <IconButton size="small" onClick={(e) => toggleCollapse(wrapId, e)} sx={{ p: 0.2 }}>
                            <ExpandMoreIcon sx={{ fontSize: 12, transform: isCollapsed ? 'rotate(-90deg)' : 'none', transition: '0.2s' }} />
                          </IconButton>
                          <HighlightAltIcon sx={{ fontSize: 13, color: '#ff9f43' }} />
                          <Typography sx={{ fontSize: 10.5, color: '#444', textOverflow: 'ellipsis', overflow: 'hidden', whiteSpace: 'nowrap', maxWidth: 120 }}>
                            {f.label || f.name} Container
                          </Typography>
                        </Box>
                        <Box sx={{ display: 'flex', gap: 0.1 }}>
                          <IconButton size="small" disabled={idx === 0} onClick={(e) => { e.stopPropagation(); onMoveUp(idx); }} sx={{ p: 0.1 }}>
                            <ArrowUpwardIcon sx={{ fontSize: 11 }} />
                          </IconButton>
                          <IconButton size="small" disabled={idx === fields.length - 1} onClick={(e) => { e.stopPropagation(); onMoveDown(idx); }} sx={{ p: 0.1 }}>
                            <ArrowDownwardIcon sx={{ fontSize: 11 }} />
                          </IconButton>
                        </Box>
                      </Box>
                    </Box>

                    {!isCollapsed && (
                      <Box sx={{ pl: 2, display: 'flex', flexDirection: 'column', gap: 0.2, mt: 0.2, borderLeft: '1px dashed #ddd' }}>
                        {/* Label Node */}
                        <Box sx={{
                          display: 'flex', alignItems: 'center', gap: 1, cursor: 'pointer',
                          p: 0.3, borderRadius: 0.5,
                          bgcolor: selectedId === labelId ? '#f3f0ff' : 'transparent',
                          borderLeft: hoverId === labelId ? '3px solid #3858e9' : '3px solid transparent'
                        }}
                          onClick={(e) => { e.stopPropagation(); onSelect(labelId); }}
                          onMouseEnter={() => onHover(labelId)}
                          onMouseLeave={() => onHover(null)}>
                          <LabelIcon sx={{ fontSize: 11, color: '#3858e9' }} />
                          <Typography sx={{ fontSize: 9.5 }}>Label: {f.label || f.name}</Typography>
                        </Box>
                        {/* Input Node */}
                        <Box sx={{
                          display: 'flex', alignItems: 'center', gap: 1, cursor: 'pointer',
                          p: 0.3, borderRadius: 0.5,
                          bgcolor: selectedId === inputId ? '#f3f0ff' : 'transparent',
                          borderLeft: hoverId === inputId ? '3px solid #2e86de' : '3px solid transparent'
                        }}
                          onClick={(e) => { e.stopPropagation(); onSelect(inputId); }}
                          onMouseEnter={() => onHover(inputId)}
                          onMouseLeave={() => onHover(null)}>
                          <InputIcon sx={{ fontSize: 11, color: '#2e86de' }} />
                          <Typography sx={{ fontSize: 9.5 }}>Input ({f.type})</Typography>
                        </Box>
                      </Box>
                    )}
                  </Box>
                );
              })}

              {/* Submit Button Node */}
              <Box sx={{
                display: 'flex', alignItems: 'center', gap: 1, cursor: 'pointer',
                p: 0.4, borderRadius: 1,
                bgcolor: selectedId === 'submit-button' ? '#f3f0ff' : 'transparent',
                borderLeft: hoverId === 'submit-button' ? '3px solid #ee5253' : '3px solid transparent'
              }}
                onClick={(e) => { e.stopPropagation(); onSelect('submit-button'); }}
                onMouseEnter={() => onHover('submit-button')}
                onMouseLeave={() => onHover(null)}>
                <Button size="small" sx={{ minWidth: 0, p: 0.2 }} disabled>
                  <ExpandMoreIcon sx={{ fontSize: 12, visibility: 'hidden' }} />
                </Button>
                <TuneIcon sx={{ fontSize: 13, color: '#ee5253' }} />
                <Typography sx={{ fontSize: 11, fontWeight: 600 }}>Submit Button</Typography>
              </Box>
            </Box>
          )}
        </Box>
      </Box>

      {/* Resize dots */}
      <Box sx={{ borderTop: '1px solid #eee', py: 0.3, textAlign: 'center', bgcolor: '#fafafa', fontSize: 10, color: '#bbb' }}>
        •••
      </Box>
    </Paper>
  );
}

export default function BuiltInForms() {
  const [forms, setForms] = useState<any[]>([]);
  const [loading, setLoading] = useState(false);
  const [editingForm, setEditingForm] = useState<any | null>(null);

  // Form Fields & Settings
  const [fields, setFields] = useState<any[]>([]);
  const [settings, setSettings] = useState<any>(defaultSettings());

  // Edit Panel Tab
  const [editTab, setEditTab] = useState(0);
  const [selectedId, setSelectedId] = useState<string | null>(null);
  const [hoverId, setHoverId] = useState<string | null>(null);

  // Structure Navigator floating visibility
  const [showNavigator, setShowNavigator] = useState(true);

  // Loaded CRM original fields mapping to identify mandatory ones
  const [crmMandatoryFields, setCrmMandatoryFields] = useState<Set<string>>(new Set());

  // Add/Edit Dialog
  const [fieldDialogOpen, setFieldDialogOpen] = useState(false);
  const [currentFieldIdx, setCurrentFieldIdx] = useState<number | null>(null);
  const [fieldForm, setFieldForm] = useState<any>(emptyField());

  // Warnings / Snackbars
  const [warningOpen, setWarningOpen] = useState(false);
  const [warningMsg, setWarningMsg] = useState('');
  const [successMsg, setSuccessMsg] = useState('');

  const fetchForms = async () => {
    setLoading(true);
    const fd = new FormData();
    fd.append('action', 'smack_ccp_get_builtin_forms');
    fd.append('securekey', smack_ccp_data?.nonce || '');
    try {
      const res = await axios.post(smack_ccp_data?.ajax_url || '', fd);
      if (res.data.success) {
        setForms(res.data.data.forms || []);
      }
    } catch (e) {
      console.error(e);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchForms();
  }, []);

  // Determine if a field is a system-mandatory CRM field.
  // Mandatory status is resolved ONLY from:
  //   1. field.mandatory flag — explicitly set after CRM schema is loaded
  //   2. crmMandatoryFields — live set populated by smack_ccp_retrieve_provider_fields
  // Never hardcoded by field name so the Form Builder stays CRM-agnostic.
  const isFieldCrmMandatory = (field: any) => {
    if (!field || !field.name) return false;
    if (field.mandatory) return true;
    const nameLower = field.name.toLowerCase();
    if (crmMandatoryFields.has(nameLower)) return true;
    return false;
  };

  const startEditing = async (form: any) => {
    setEditingForm(form);

    // Form Builder forms are CRM-agnostic: reset 'mandatory' on every field so
    // stale values from old saves don't lock the editor. CRM mandatory status is
    // only populated via the live crmMandatoryFields set when a CRM is connected.
    const isBuilderForm = !form.credentials_id;
    const sanitizedFields = (form.fields || []).map((f: any) =>
      isBuilderForm ? { ...f, mandatory: false } : f
    );
    setFields(sanitizedFields);

    setSettings({
      ...defaultSettings(),
      ...(form.form_settings || {})
    });
    setEditTab(0);
    setSelectedId(null);
    setShowNavigator(true);
    setCrmMandatoryFields(new Set());

    // Fetch live provider schema from CRM to find which fields are truly mandatory
    if (form.credentials_id && form.module) {
      const fd = new FormData();
      fd.append('action', 'smack_ccp_retrieve_provider_fields');
      fd.append('securekey', smack_ccp_data?.nonce || '');
      fd.append('credentials_id', String(form.credentials_id));
      fd.append('module_type', form.module);
      try {
        const res = await axios.post(smack_ccp_data?.ajax_url || '', fd);
        if (res.data.success) {
          const crmFields = res.data.data.provider_fields || [];
          const mandatorySet = new Set<string>();
          crmFields.forEach((f: any) => {
            if (f.required || f.mandatory) {
              mandatorySet.add(f.name.toLowerCase());
            }
          });
          setCrmMandatoryFields(mandatorySet);
        }
      } catch (e) {
        console.error('Error retrieving CRM mandatory fields:', e);
      }
    }
  };

  const handleSave = async () => {
    if (!editingForm) return;

    // Safety check before saving: verify all system-mandatory CRM fields remain required
    for (let i = 0; i < fields.length; i++) {
      if (isFieldCrmMandatory(fields[i]) && !fields[i].required) {
        setWarningMsg(`"${fields[i].label || fields[i].name}" is mandatory in CRM. You must set it to Required before saving.`);
        setWarningOpen(true);
        return;
      }
    }

    setLoading(true);
    const fd = new FormData();
    fd.append('action', 'smack_ccp_save_builtin_form');
    fd.append('securekey', smack_ccp_data?.nonce || '');
    fd.append('form_id', editingForm.id);
    fd.append('fields', JSON.stringify(fields));
    fd.append('form_settings', JSON.stringify(settings));

    try {
      const res = await axios.post(smack_ccp_data?.ajax_url || '', fd);
      if (res.data.success) {
        setSuccessMsg('Form configuration saved successfully!');
        fetchForms();
        setEditingForm(null);
      } else {
        setWarningMsg(res.data.data?.message || 'Failed to save configuration');
        setWarningOpen(true);
      }
    } catch (e) {
      console.error(e);
      setWarningMsg('AJAX request failed.');
      setWarningOpen(true);
    } finally {
      setLoading(false);
    }
  };

  const moveFieldUp = (idx: number) => {
    if (idx === 0) return;
    const list = [...fields];
    const temp = list[idx];
    list[idx] = list[idx - 1];
    list[idx - 1] = temp;
    setFields(list);
  };

  const moveFieldDown = (idx: number) => {
    if (idx === fields.length - 1) return;
    const list = [...fields];
    const temp = list[idx];
    list[idx] = list[idx + 1];
    list[idx + 1] = temp;
    setFields(list);
  };

  const toggleRequired = (idx: number, val: boolean) => {
    const field = fields[idx];
    if (isFieldCrmMandatory(field) && !val) {
      setWarningMsg(`"${field.label || field.name}" is a mandatory system field and must remain required.`);
      setWarningOpen(true);
      return;
    }
    const list = [...fields];
    list[idx] = { ...field, required: val };
    setFields(list);
  };

  const deleteField = (idx: number) => {
    const field = fields[idx];
    if (isFieldCrmMandatory(field)) {
      setWarningMsg(`"${field.label || field.name}" is a mandatory system field and cannot be deleted.`);
      setWarningOpen(true);
      return;
    }
    const list = fields.filter((_, i) => i !== idx);
    setFields(list);
  };

  const openAddField = () => {
    setCurrentFieldIdx(null);
    setFieldForm(emptyField());
    setFieldDialogOpen(true);
  };

  const openEditField = (idx: number) => {
    setCurrentFieldIdx(idx);
    setFieldForm({ ...emptyField(), ...fields[idx] });
    setFieldDialogOpen(true);
  };

  const saveFieldDialog = () => {
    if (!fieldForm.name || !fieldForm.label) {
      alert('Field Label and Name are required.');
      return;
    }
    const list = [...fields];
    if (currentFieldIdx !== null) {
      const oldField = list[currentFieldIdx];
      if (isFieldCrmMandatory(oldField) && fieldForm.required === false) {
        setWarningMsg(`"${oldField.label || oldField.name}" is mandatory and must remain required.`);
        setWarningOpen(true);
        return;
      }
      list[currentFieldIdx] = { ...oldField, ...fieldForm };
    } else {
      list.push(fieldForm);
    }
    setFields(list);
    setFieldDialogOpen(false);
  };

  const updateFieldProp = (idx: number, prop: string, val: any) => {
    const list = [...fields];
    list[idx] = { ...list[idx], [prop]: val };
    setFields(list);
  };

  if (!editingForm) {
    return (
      <Box sx={{ p: 0 }}>

        <Box sx={{ display: 'grid', gridTemplateColumns: { xs: '1fr', md: '1fr 1fr' }, gap: 3 }}>
          {forms.map((f) => (
            <Paper
              key={f.id}
              elevation={0}
              sx={{
                p: 3,
                borderRadius: 3,
                border: '1px solid #eaedf2',
                background: '#ffffff',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                gap: 2,
                transition: 'all 0.2s ease',
                '&:hover': { boxShadow: '0 4px 12px rgba(0,0,0,0.05)', borderColor: '#3858e9' }
              }}
            >
              <Box sx={{ display: 'flex', alignItems: 'center', gap: 2 }}>
                <Box sx={{ width: 48, height: 48, borderRadius: '12px', backgroundColor: '#f8fafc', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                  <AutoAwesomeIcon sx={{ color: '#3858e9', fontSize: 24 }} />
                </Box>
                <Box>
                  <Typography variant="h6" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '16px', lineHeight: 1.4 }}>{f.form_name}</Typography>
                  <Typography variant="body2" sx={{ color: '#50575e', fontSize: '13px', mt: 0.25 }}>
                    {(f.fields || []).length} field{(f.fields || []).length !== 1 ? 's' : ''} configured
                  </Typography>
                </Box>
              </Box>
              <Button
                variant="contained"
                startIcon={<EditIcon sx={{ fontSize: 18 }} />}
                onClick={() => startEditing(f)}
                sx={{ textTransform: 'none', borderRadius: 2, bgcolor: '#3858e9', fontWeight: 600, fontSize: '13px', px: 2, py: 1, boxShadow: 'none', '&:hover': { bgcolor: '#2945ba', boxShadow: 'none' } }}
              >
                Edit Form
              </Button>

            </Paper>
          ))}
        </Box>

        {/* Loading indicator */}
        {loading && (
          <Typography sx={{ mt: 4, color: '#888', textAlign: 'center' }}>Loading forms&hellip;</Typography>
        )}
      </Box>
    );
  }

  const getSelectedIdx = () => {
    if (!selectedId) return null;
    const parts = selectedId.split('-');
    if (parts.length === 2) {
      return parseInt(parts[1], 10);
    }
    return null;
  };

  const selIdx = getSelectedIdx();

  return (
    <Box sx={{ p: 0, minHeight: 'auto' }}>
      {/* Header Bar */}
      <Paper elevation={0} sx={{ p: 3, mb: 3, display: 'flex', justifyContent: 'space-between', alignItems: 'center', borderRadius: 3, border: '1px solid #eaedf2', bgcolor: '#ffffff' }}>
        <Box>
          <Typography variant="h6" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '16px', lineHeight: 1.4 }}>Editing: {editingForm.form_name}</Typography>
          <Typography variant="body2" sx={{ color: '#50575e', fontSize: '13px', mt: 0.25 }}>Customize form structure, styling, and submission handlers</Typography>
        </Box>
        <Box sx={{ display: 'flex', gap: 1.5 }}>
          <Button variant="outlined" startIcon={<CancelIcon />} onClick={() => setEditingForm(null)} sx={{ borderRadius: 2, textTransform: 'none', borderColor: '#eaedf2', color: '#50575e', fontWeight: 500, fontSize: '13px', '&:hover': { bgcolor: '#f8fafc', borderColor: '#eaedf2' } }}>
            Cancel
          </Button>
          <Button variant="contained" startIcon={<SaveIcon />} onClick={handleSave} sx={{ borderRadius: 2, textTransform: 'none', bgcolor: '#3858e9', fontWeight: 600, fontSize: '13px', boxShadow: 'none', '&:hover': { bgcolor: '#2945ba', boxShadow: 'none' } }}>
            Save Changes
          </Button>
        </Box>
      </Paper>

      {/* Tabs Selector */}
      <Tabs value={editTab} onChange={(e, v) => setEditTab(v)} sx={{ mb: 3, borderBottom: '1px solid #eaedf2', '& .MuiTab-root': { textTransform: 'none', fontWeight: 600, fontSize: '14px', color: '#50575e' }, '& .Mui-selected': { color: '#3858e9' }, '& .MuiTabs-indicator': { backgroundColor: '#3858e9' } }}>
        <Tab label="Fields Overview" />
        <Tab label="Visual Form Editor" />
      </Tabs>

      {/* TAB 1: Fields Overview */}
      {editTab === 0 && (
        <Paper elevation={0} sx={{ p: 3, border: '1px solid #eaedf2', borderRadius: 3, bgcolor: '#ffffff' }}>
          <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', mb: 3 }}>
            <Typography variant="h6" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '16px' }}>Form Fields Configuration</Typography>
            <Button variant="contained" startIcon={<AddIcon />} onClick={openAddField} sx={{ textTransform: 'none', borderRadius: 2, bgcolor: '#3858e9', fontWeight: 600, fontSize: '13px', boxShadow: 'none', '&:hover': { bgcolor: '#0e9471', boxShadow: 'none' } }}>
              Add Custom Field
            </Button>
          </Box>
          <TableContainer sx={{
            overflowX: 'auto',
            '&::-webkit-scrollbar': { height: '8px' },
            '&::-webkit-scrollbar-track': { background: '#f1f1f1', borderRadius: '4px' },
            '&::-webkit-scrollbar-thumb': { background: '#c1c1c1', borderRadius: '4px', '&:hover': { background: '#a8a8a8' } }
          }}>
            <Table sx={{ minWidth: 1100 }}>
              <TableHead sx={{ bgcolor: '#f8fafc' }}>
                <TableRow>
                  <TableCell sx={{ fontWeight: 600, fontSize: '13px', color: '#1d2327', minWidth: 180, borderBottom: '1px solid #eaedf2' }}>Field Label</TableCell>
                  <TableCell sx={{ fontWeight: 600, fontSize: '13px', color: '#1d2327', minWidth: 120, borderBottom: '1px solid #eaedf2' }}>Field Name</TableCell>
                  <TableCell sx={{ fontWeight: 600, fontSize: '13px', color: '#1d2327', minWidth: 140, borderBottom: '1px solid #eaedf2' }}>Field Type</TableCell>
                  <TableCell sx={{ fontWeight: 600, fontSize: '13px', color: '#1d2327', minWidth: 80, borderBottom: '1px solid #eaedf2' }}>Required</TableCell>
                  <TableCell sx={{ fontWeight: 600, fontSize: '13px', color: '#1d2327', minWidth: 100, borderBottom: '1px solid #eaedf2' }}>Mandatory</TableCell>
                  <TableCell sx={{ fontWeight: 600, fontSize: '13px', color: '#1d2327', minWidth: 180, borderBottom: '1px solid #eaedf2' }}>Default Value</TableCell>
                  <TableCell sx={{ fontWeight: 600, fontSize: '13px', color: '#1d2327', minWidth: 120, borderBottom: '1px solid #eaedf2' }}>Width</TableCell>
                  <TableCell align="right" sx={{ fontWeight: 600, fontSize: '13px', color: '#1d2327', minWidth: 160, borderBottom: '1px solid #eaedf2' }}>Actions</TableCell>
                </TableRow>
              </TableHead>
              <TableBody>
                {fields.map((f, idx) => {
                  const isCrmMand = isFieldCrmMandatory(f);
                  return (
                    <TableRow key={idx} hover>
                      <TableCell>
                        <TextField fullWidth size="small" value={f.label || ''} onChange={(e) => updateFieldProp(idx, 'label', e.target.value)} sx={{ '& .MuiInputBase-root': { height: 35 }, '& input': { fontSize: 12 } }} />
                      </TableCell>
                      <TableCell sx={{ fontSize: 12, color: '#666' }}><code>{f.name}</code></TableCell>
                      <TableCell>
                        <Select fullWidth size="small" value={f.type || 'text'} onChange={(e) => updateFieldProp(idx, 'type', e.target.value)} sx={{ fontSize: 12, height: 35 }}>
                          {FIELD_TYPES.map(t => <MenuItem key={t} value={t} sx={{ fontSize: 12 }}>{t}</MenuItem>)}
                        </Select>
                      </TableCell>
                      <TableCell>
                        <Switch
                          size="small"
                          checked={!!f.required || isCrmMand}
                          disabled={isCrmMand}
                          onChange={(e) => toggleRequired(idx, e.target.checked)}
                          sx={{
                            '& .MuiSwitch-switchBase.Mui-checked': { color: '#3858e9' },
                            '& .MuiSwitch-switchBase.Mui-checked + .MuiSwitch-track': { backgroundColor: '#3858e9' }
                          }}
                        />
                      </TableCell>
                      <TableCell>
                        <Chip label={isCrmMand ? 'Mandatory' : 'Optional'} size="small" color={isCrmMand ? 'error' : 'default'} variant="outlined" sx={{ fontSize: 10 }} />
                      </TableCell>
                      <TableCell>
                        <TextField fullWidth size="small" value={f.default_value || ''} placeholder="N/A" onChange={(e) => updateFieldProp(idx, 'default_value', e.target.value)} sx={{ '& .MuiInputBase-root': { height: 35 }, '& input': { fontSize: 12 } }} />
                      </TableCell>
                      <TableCell>
                        <Select fullWidth size="small" value={f.width || '100%'} onChange={(e) => updateFieldProp(idx, 'width', e.target.value)} sx={{ fontSize: 12, height: 35 }}>
                          {['25%', '33%', '50%', '66%', '75%', '100%'].map(w => <MenuItem key={w} value={w} sx={{ fontSize: 12 }}>{w}</MenuItem>)}
                        </Select>
                      </TableCell>
                      <TableCell align="right">
                        <Box sx={{ display: 'flex', gap: 0.5, justifyContent: 'flex-end' }}>
                          <IconButton size="small" onClick={() => openEditField(idx)} title="Edit details">
                            <EditIcon sx={{ fontSize: 16 }} />
                          </IconButton>
                          <IconButton size="small" disabled={idx === 0} onClick={() => moveFieldUp(idx)} title="Move up">
                            <ArrowUpwardIcon sx={{ fontSize: 16 }} />
                          </IconButton>
                          <IconButton size="small" disabled={idx === fields.length - 1} onClick={() => moveFieldDown(idx)} title="Move down">
                            <ArrowDownwardIcon sx={{ fontSize: 16 }} />
                          </IconButton>
                          <IconButton size="small" color="error" disabled={isCrmMand} onClick={() => deleteField(idx)} title={isCrmMand ? "Mandatory CRM field" : "Delete field"}>
                            <DeleteIcon sx={{ fontSize: 16 }} />
                          </IconButton>
                        </Box>
                      </TableCell>
                    </TableRow>
                  );
                })}
              </TableBody>
            </Table>
          </TableContainer>
        </Paper>
      )}

      {/* TAB 2: Visual Form Editor */}
      {editTab === 1 && (
        <Grid container spacing={3}>
          {/* Left Column: Styles and settings */}
          <Grid size={{ xs: 12, md: 5 }}>
            {/* Action Settings Accordion */}
            <Accordion elevation={0} sx={{ mb: 3, border: '1px solid #eaedf2', borderRadius: 3, '&:before': { display: 'none' } }}>
              <AccordionSummary expandIcon={<ExpandMoreIcon sx={{ color: '#50575e' }} />}>
                <Typography variant="h6" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '15px' }}>Post-Submission Actions</Typography>
              </AccordionSummary>
              <AccordionDetails sx={{ display: 'flex', flexDirection: 'column', gap: 2.5, px: 3, pb: 3, pt: 0 }}>
                <FormControl size="small" fullWidth>
                  <Typography variant="body2" sx={{ fontSize: '13px', fontWeight: 600, color: '#1d2327', mb: 0.75 }}>Action After Submission</Typography>
                  <Select value={settings.after_submit} onChange={(e) => setSettings({ ...settings, after_submit: e.target.value })} sx={{ fontSize: '13px', '& .MuiSelect-select': { py: 1 } }}>
                    <MenuItem value="replace" sx={{ fontSize: '13px' }}>Replace with Thank You Text</MenuItem>
                    <MenuItem value="redirect" sx={{ fontSize: '13px' }}>Redirect to URL</MenuItem>
                    <MenuItem value="alert" sx={{ fontSize: '13px' }}>Browser Alert Message</MenuItem>
                    <MenuItem value="popup" sx={{ fontSize: '13px' }}>Trigger Popup Modal</MenuItem>
                  </Select>
                </FormControl>

                {settings.after_submit === 'replace' && (
                  <>
                    <TextField label="Thank You Content (HTML)" multiline rows={4} size="small" value={settings.thankyou_content}
                      onChange={(e) => setSettings({ ...settings, thankyou_content: e.target.value })} />
                    <Box sx={{ display: 'flex', gap: 1 }}>
                      <TextField label="Padding" size="small" value={settings.thankyou_padding} onChange={(e) => setSettings({ ...settings, thankyou_padding: e.target.value })} />
                      <TextField label="Text Align" size="small" value={settings.thankyou_text_align} onChange={(e) => setSettings({ ...settings, thankyou_text_align: e.target.value })} />
                    </Box>
                    <Box sx={{ display: 'flex', gap: 1 }}>
                      <TextField label="BG Color" size="small" value={settings.thankyou_bg} onChange={(e) => setSettings({ ...settings, thankyou_bg: e.target.value })} />
                      <TextField label="Text Color" size="small" value={settings.thankyou_color} onChange={(e) => setSettings({ ...settings, thankyou_color: e.target.value })} />
                    </Box>
                  </>
                )}

                {settings.after_submit === 'redirect' && (
                  <TextField label="Redirect URL" size="small" fullWidth value={settings.redirect_url} onChange={(e) => setSettings({ ...settings, redirect_url: e.target.value })} />
                )}

                {settings.after_submit === 'alert' && (
                  <TextField label="Alert Message" size="small" fullWidth value={settings.success_message} onChange={(e) => setSettings({ ...settings, success_message: e.target.value })} />
                )}
              </AccordionDetails>
            </Accordion>

            {/* Element Style Editor panel */}
            <Paper elevation={0} sx={{ p: 3, border: '1px solid #eaedf2', borderRadius: 3, mb: 3 }}>
              <Typography variant="h6" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '15px', mb: 2 }}>Element Style Editor</Typography>

              {selectedId === 'form-container' && (
                <ElementStyleEditor label="Main Form Container" style={settings.form_container_style} showLayoutControls
                  onChange={(newStyle) => setSettings({ ...settings, form_container_style: newStyle })} />
              )}

              {selectedId === 'submit-button' && (
                <>
                  <ElementStyleEditor
                    label="Submit Button"
                    style={settings.submit_button_style}
                    textLabel={settings.submit_button_text || 'Submit'}
                    onTextLabelChange={(newText) => setSettings({ ...settings, submit_button_text: newText })}
                    onChange={(newStyle) => setSettings({ ...settings, submit_button_style: newStyle })}
                  />
                  <Paper sx={{ p: 2, border: '1px solid #e0e0e0', borderRadius: 2, mt: 1.5 }}>
                    <Typography sx={{ fontSize: 13, fontWeight: 700, color: '#6c5ce7', mb: 2 }}>Submit loading state</Typography>
                    <Grid container spacing={2}>
                      <Grid size={{ xs: 12 }}>
                        <TextField
                          label="Loading Text"
                          value={settings.submit_button_loading_text !== undefined ? settings.submit_button_loading_text : 'Submitting...'}
                          size="small"
                          fullWidth
                          onChange={(e) => setSettings({ ...settings, submit_button_loading_text: e.target.value })}
                          inputProps={{ style: { fontSize: 12 } }}
                          InputLabelProps={{ style: { fontSize: 12 } }}
                          placeholder="e.g. Submitting..."
                        />
                      </Grid>
                      <Grid size={{ xs: 12 }}>
                        <FormControl fullWidth size="small">
                          <Typography sx={{ fontSize: 11, mb: 0.5, fontWeight: 600 }}>Loading Indicator</Typography>
                          <Select
                            value={settings.submit_button_loading_indicator || 'spinner'}
                            onChange={(e) => setSettings({ ...settings, submit_button_loading_indicator: e.target.value })}
                            sx={{ fontSize: 12 }}
                          >
                            <MenuItem value="none" sx={{ fontSize: 12 }}>None</MenuItem>
                            <MenuItem value="spinner" sx={{ fontSize: 12 }}>Standard CSS Spinner</MenuItem>
                            <MenuItem value="custom_gif" sx={{ fontSize: 12 }}>Custom Spinner GIF</MenuItem>
                          </Select>
                        </FormControl>
                      </Grid>
                      {(settings.submit_button_loading_indicator === 'custom_gif') && (
                        <Grid size={{ xs: 12 }}>
                          <TextField
                            label="Custom Spinner GIF URL"
                            value={settings.submit_button_loading_gif_url || ''}
                            size="small"
                            fullWidth
                            onChange={(e) => setSettings({ ...settings, submit_button_loading_gif_url: e.target.value })}
                            inputProps={{ style: { fontSize: 12 } }}
                            InputLabelProps={{ style: { fontSize: 12 } }}
                            placeholder="e.g. https://example.com/loading.gif"
                          />
                        </Grid>
                      )}
                    </Grid>
                  </Paper>
                </>
              )}

              {selectedId?.startsWith('wrapper-') && selIdx !== null && (
                <ElementStyleEditor label={`"${fields[selIdx]?.label || fields[selIdx]?.name}" Wrapper`}
                  style={fields[selIdx]?.wrapper_style} showLayoutControls
                  onChange={(newStyle) => {
                    const list = [...fields];
                    list[selIdx] = { ...list[selIdx], wrapper_style: newStyle };
                    setFields(list);
                  }} />
              )}

              {selectedId?.startsWith('label-') && selIdx !== null && (
                <ElementStyleEditor
                  label={`"${fields[selIdx]?.label || fields[selIdx]?.name}" Label`}
                  style={fields[selIdx]?.label_style}
                  textLabel={fields[selIdx]?.label || ''}
                  onTextLabelChange={(newVal) => {
                    const list = [...fields];
                    list[selIdx] = { ...list[selIdx], label: newVal };
                    setFields(list);
                  }}
                  onChange={(newStyle) => {
                    const list = [...fields];
                    list[selIdx] = { ...list[selIdx], label_style: newStyle };
                    setFields(list);
                  }}
                />
              )}

              {selectedId?.startsWith('input-') && selIdx !== null && (
                <ElementStyleEditor label={`"${fields[selIdx]?.label || fields[selIdx]?.name}" Input`}
                  style={fields[selIdx]?.input_style}
                  onChange={(newStyle) => {
                    const list = [...fields];
                    list[selIdx] = { ...list[selIdx], input_style: newStyle };
                    setFields(list);
                  }} />
              )}

              {!selectedId && (
                <Box sx={{ p: 3, textAlign: 'center', border: '1px dashed #ccc', borderRadius: 2, bgcolor: '#fafafa' }}>
                  <Typography sx={{ fontSize: 12, color: '#888' }}>
                    Click any element in the live preview or select one from the Structure panel to modify its styles and content.
                  </Typography>
                </Box>
              )}
            </Paper>
          </Grid>

          {/* Right Column: Preview and structure */}
          <Grid size={{ xs: 12, md: 7 }} sx={{ position: 'relative' }}>
            <Paper elevation={0} sx={{ p: 4, border: '1px solid #eaedf2', borderRadius: 3, position: 'relative', minHeight: 480, bgcolor: '#ffffff' }}>
              <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', mb: 3 }}>
                <Box sx={{ bgcolor: '#3858e9', color: 'white', px: 1.5, py: 0.5, borderRadius: 1.5, fontSize: '11px', fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                  Live Form Preview
                </Box>
                <Button
                  size="small"
                  variant={showNavigator ? "contained" : "outlined"}
                  onClick={() => setShowNavigator(!showNavigator)}
                  startIcon={<AccountTreeIcon sx={{ fontSize: 16 }} />}
                  sx={{ textTransform: 'none', borderRadius: 2, fontSize: '13px', fontWeight: 600, boxShadow: 'none', ...(showNavigator ? { bgcolor: '#3858e9', '&:hover': { bgcolor: '#2945ba', boxShadow: 'none' } } : { borderColor: '#eaedf2', color: '#50575e', '&:hover': { bgcolor: '#f8fafc', borderColor: '#eaedf2' } }) }}
                >
                  Structure Navigator
                </Button>
              </Box>

              {/* Form Title & Desc inputs */}
              <Box sx={{ mb: 4 }}>
                <Typography variant="h5" sx={{ mb: 0.5 }}>
                  <InputBase value={settings.header_title || ''} placeholder="Form Title" fullWidth
                    onChange={(e) => setSettings({ ...settings, header_title: e.target.value })} sx={{ fontWeight: 600, fontSize: '24px', color: '#1d2327' }} />
                </Typography>
                <Typography variant="body2">
                  <InputBase value={settings.header_desc || ''} placeholder="Form Description" fullWidth
                    onChange={(e) => setSettings({ ...settings, header_desc: e.target.value })} sx={{ fontSize: '14px', color: '#50575e' }} />
                </Typography>
              </Box>

              {/* Form Container */}
              <Box onClick={(e) => { e.stopPropagation(); setSelectedId('form-container'); }}
                sx={{
                  p: 2.5, borderRadius: 2, cursor: 'pointer', transition: 'all 0.2s',
                  border: selectedId === 'form-container' ? '2px solid #6c5ce7' : hoverId === 'form-container' ? '2px dashed #6c5ce7' : '1px solid #eee',
                  boxShadow: selectedId === 'form-container' ? '0 0 10px rgba(108,92,231,0.2)' : 'none',
                  ...styleObj(settings.form_container_style)
                }}>

                {fields.map((f, idx) => {
                  const isSelWrap = selectedId === `wrapper-${idx}`;
                  const isSelLabel = selectedId === `label-${idx}`;
                  const isSelInput = selectedId === `input-${idx}`;

                  const isHoverWrap = hoverId === `wrapper-${idx}`;
                  const isHoverLabel = hoverId === `label-${idx}`;
                  const isHoverInput = hoverId === `input-${idx}`;

                  const wrapStyle = styleObj(f.wrapper_style || {});
                  const labelStyle = styleObj(f.label_style || {});
                  const inputStyle = styleObj(f.input_style || {});
                  const isCrmMand = isFieldCrmMandatory(f);

                  return (
                    <Box key={idx} onClick={(e) => { e.stopPropagation(); setSelectedId(`wrapper-${idx}`); }}
                      sx={{
                        mb: 2, p: 1, borderRadius: 2, cursor: 'pointer', transition: 'all 0.2s',
                        border: isSelWrap ? '2px solid #ff9f43' : isHoverWrap ? '2px dashed #ff9f43' : '1px dashed transparent',
                        boxShadow: isSelWrap ? '0 0 8px rgba(255,159,67,0.2)' : 'none',
                        width: f.width || '100%', display: 'block',
                        ...wrapStyle
                      }}>

                      {/* Field Label */}
                      {f.type !== 'checkbox' && (
                        <Box onClick={(e) => { e.stopPropagation(); setSelectedId(`label-${idx}`); }}
                          sx={{
                            display: 'inline-block', cursor: 'pointer', p: 0.2, borderRadius: 1, transition: 'all 0.1s',
                            border: isSelLabel ? '2px solid #3858e9' : isHoverLabel ? '2px dashed #3858e9' : 'none',
                            fontWeight: 600, fontSize: 13, mb: 0.5, color: '#333',
                            ...labelStyle
                          }}>
                          {f.label || f.name}
                          {(f.required || isCrmMand) && <span style={{ color: 'red', marginLeft: 4 }}>*</span>}
                        </Box>
                      )}

                      {/* Input Preview */}
                      <Box onClick={(e) => { e.stopPropagation(); setSelectedId(`input-${idx}`); }}
                        sx={{
                          cursor: 'pointer', p: 0.2, borderRadius: 1.5, transition: 'all 0.1s',
                          border: isSelInput ? '2px solid #2e86de' : isHoverInput ? '2px dashed #2e86de' : 'none',
                          width: '100%'
                        }}>

                        {f.type === 'textarea' ? (
                          <textarea disabled placeholder={f.placeholder || 'Enter text here...'}
                            style={{
                              width: '100%', padding: '10px', borderRadius: '6px', border: '1px solid #ccc', fontSize: '13px', minHeight: '80px', fontFamily: 'inherit',
                              ...inputStyle
                            }} />
                        ) : f.type === 'select' ? (
                          <select disabled style={{
                            width: '100%', padding: '10px', borderRadius: '6px', border: '1px solid #ccc', fontSize: '13px', backgroundColor: '#fff',
                            ...inputStyle
                          }}>
                            <option>Select Option...</option>
                          </select>
                        ) : f.type === 'checkbox' ? (
                          <Box sx={{ display: 'flex', alignItems: 'center', gap: 1, ...inputStyle }}>
                            <input type="checkbox" disabled />
                            <Typography sx={{ fontSize: 13, fontWeight: 600 }}>{f.label || f.name}</Typography>
                          </Box>
                        ) : (
                          <input type={f.type || 'text'} disabled placeholder={f.placeholder || `Enter ${f.label || f.name}...`}
                            style={{
                              width: '100%', padding: '10px', borderRadius: '6px', border: '1px solid #ccc', fontSize: '13px',
                              ...inputStyle
                            }} />
                        )}
                      </Box>
                    </Box>
                  );
                })}

                {/* Submit button preview */}
                <Box onClick={(e) => { e.stopPropagation(); setSelectedId('submit-button'); }}
                  sx={{
                    mt: 3, display: 'inline-block', cursor: 'pointer', p: 0.5, borderRadius: 2, transition: 'all 0.2s',
                    border: selectedId === 'submit-button' ? '2px solid #ee5253' : hoverId === 'submit-button' ? '2px dashed #ee5253' : 'none'
                  }}>
                  <Button variant="contained" disabled
                    sx={{
                      bgcolor: settings.theme_color || '#6c5ce7', color: 'white', px: 4, py: 1.2, textTransform: 'none', borderRadius: 2, fontWeight: 700,
                      ...styleObj(settings.submit_button_style)
                    }}>
                    {settings.submit_button_text || 'Submit'}
                  </Button>
                </Box>
              </Box>

              {/* Floating Structure Panel inside form preview container */}
              {showNavigator && (
                <StructurePanel
                  fields={fields}
                  selectedId={selectedId}
                  onSelect={setSelectedId}
                  hoverId={hoverId}
                  onHover={setHoverId}
                  onMoveUp={moveFieldUp}
                  onMoveDown={moveFieldDown}
                  onClose={() => setShowNavigator(false)}
                />
              )}
            </Paper>
          </Grid>
        </Grid>
      )}

      {/* Field Configuration Dialog (Add/Edit) */}
      <Dialog open={fieldDialogOpen} onClose={() => setFieldDialogOpen(false)} maxWidth="xs" fullWidth PaperProps={{ sx: { borderRadius: 3, p: 1 } }}>
        <DialogTitle sx={{ fontWeight: 600, fontSize: '18px', color: '#1d2327', pb: 1 }}>{currentFieldIdx !== null ? 'Edit Field' : 'Add Custom Field'}</DialogTitle>
        <DialogContent>
          <Box sx={{ display: 'flex', flexDirection: 'column', gap: 2.5, pt: 2 }}>
            <Box>
              <Typography sx={{ fontSize: '13px', fontWeight: 600, color: '#1d2327', mb: 0.75 }}>Field Label</Typography>
              <TextField fullWidth size="small" value={fieldForm.label || ''} onChange={(e) => setFieldForm({ ...fieldForm, label: e.target.value })} sx={{ '& .MuiInputBase-root': { fontSize: '13px' } }} />
            </Box>

            <Box>
              <Typography sx={{ fontSize: '13px', fontWeight: 600, color: '#1d2327', mb: 0.75 }}>Field Name (slug)</Typography>
              <TextField fullWidth size="small" value={fieldForm.name || ''} disabled={currentFieldIdx !== null && isFieldCrmMandatory(fields[currentFieldIdx])} onChange={(e) => setFieldForm({ ...fieldForm, name: e.target.value })} sx={{ '& .MuiInputBase-root': { fontSize: '13px' } }} />
            </Box>

            <FormControl fullWidth size="small">
              <Typography sx={{ fontSize: '13px', fontWeight: 600, color: '#1d2327', mb: 0.75 }}>Field Type</Typography>
              <Select value={fieldForm.type || 'text'} onChange={(e) => setFieldForm({ ...fieldForm, type: e.target.value })} sx={{ fontSize: '13px', '& .MuiSelect-select': { py: 1 } }}>
                {FIELD_TYPES.map(t => <MenuItem key={t} value={t} sx={{ fontSize: '13px' }}>{t}</MenuItem>)}
              </Select>
            </FormControl>

            <Box>
              <Typography sx={{ fontSize: '13px', fontWeight: 600, color: '#1d2327', mb: 0.75 }}>Placeholder</Typography>
              <TextField fullWidth size="small" value={fieldForm.placeholder || ''} onChange={(e) => setFieldForm({ ...fieldForm, placeholder: e.target.value })} sx={{ '& .MuiInputBase-root': { fontSize: '13px' } }} />
            </Box>

            <Box>
              <Typography sx={{ fontSize: '13px', fontWeight: 600, color: '#1d2327', mb: 0.75 }}>Default Value</Typography>
              <TextField fullWidth size="small" value={fieldForm.default_value || ''} onChange={(e) => setFieldForm({ ...fieldForm, default_value: e.target.value })} sx={{ '& .MuiInputBase-root': { fontSize: '13px' } }} />
            </Box>

            {['select', 'radio', 'checkbox'].includes(fieldForm.type) && (
              <Box>
                <Typography sx={{ fontSize: '13px', fontWeight: 600, color: '#1d2327', mb: 0.75 }}>Options (Comma separated)</Typography>
                <TextField fullWidth size="small" value={fieldForm.options || ''} helperText="e.g. Yes, No, Maybe" onChange={(e) => setFieldForm({ ...fieldForm, options: e.target.value })} sx={{ '& .MuiInputBase-root': { fontSize: '13px' } }} />
              </Box>
            )}

            <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', mt: 1, p: 1.5, bgcolor: '#f8fafc', borderRadius: 2, border: '1px solid #eaedf2' }}>
              <Typography sx={{ fontSize: '14px', fontWeight: 600, color: '#1d2327' }}>Is Field Required?</Typography>
              <Switch
                checked={!!fieldForm.required || (currentFieldIdx !== null && isFieldCrmMandatory(fields[currentFieldIdx]))}
                disabled={currentFieldIdx !== null && isFieldCrmMandatory(fields[currentFieldIdx])}
                onChange={(e) => setFieldForm({ ...fieldForm, required: e.target.checked })}
                sx={{
                  '& .MuiSwitch-switchBase.Mui-checked': { color: '#3858e9' },
                  '& .MuiSwitch-switchBase.Mui-checked + .MuiSwitch-track': { backgroundColor: '#3858e9' }
                }}
              />
            </Box>
          </Box>
        </DialogContent>
        <DialogActions sx={{ px: 3, pb: 3, pt: 1 }}>
          <Button onClick={() => setFieldDialogOpen(false)} sx={{ textTransform: 'none', color: '#50575e', fontWeight: 600 }}>Cancel</Button>
          <Button variant="contained" onClick={saveFieldDialog} sx={{ bgcolor: '#3858e9', textTransform: 'none', fontWeight: 600, px: 3, boxShadow: 'none', '&:hover': { bgcolor: '#2945ba', boxShadow: 'none' } }}>Save Field</Button>
        </DialogActions>
      </Dialog>

      {/* Mandatory Warnings Dialog */}
      <Dialog open={warningOpen} onClose={() => setWarningOpen(false)}>
        <DialogTitle sx={{ display: 'flex', alignItems: 'center', gap: 1, color: '#d63031', fontWeight: 700 }}>
          <LockIcon /> Mandatory Field Requirement
        </DialogTitle>
        <DialogContent>
          <Typography sx={{ fontSize: 14, mt: 1 }}>{warningMsg}</Typography>
        </DialogContent>
        <DialogActions>
          <Button onClick={() => setWarningOpen(false)} variant="contained" color="error">
            Understood
          </Button>
        </DialogActions>
      </Dialog>

      {/* Action Success Snackbar */}
      <Snackbar open={!!successMsg} autoHideDuration={4000} onClose={() => setSuccessMsg('')}>
        <Alert severity="success" sx={{ width: '100%' }}>{successMsg}</Alert>
      </Snackbar>
    </Box>
  );
}
