import { useEffect, useState } from "react";
import { Grid, Typography, Box, Chip, Stack, Paper, Button, Dialog, DialogTitle, DialogContent, DialogActions } from "@mui/material";
import { useDispatch, useSelector } from 'react-redux';
import { setFormRender } from '../../../Store/Slice/formSlice';
import axios from 'axios';
import { showNotification } from "../../../Store/Slice/notificationSlice";
import WarningAmberIcon from '@mui/icons-material/WarningAmber';

declare const smack_ccp_data: {
    ajax_url: string;
    nonce: string;
    admin_page_url: string;
    imagePath: string;
    callback_url: string;
} | undefined;

// ─── Field Type Compatibility Matrix ─────────────────────────────────────────
// Maps form field types to the set of CRM field type keywords they are
// compatible with. CRM type strings are lower-cased before matching.
const FIELD_TYPE_COMPAT: Record<string, string[]> = {
    text:     ['text', 'string', 'textarea', 'email', 'phone', 'mobile', 'tel', 'telephone',
               'url', 'website', 'link', 'number', 'integer', 'double', 'currency', 'decimal',
               'picklist', 'lookup', 'auto_number', 'autonumber', 'formula', 'rollup',
               'multiselectpicklist', 'multi_select', 'boolean', 'checkbox', 'date',
               'datetime', 'date_time', 'timestamp', 'owner', 'user', 'reference', 'id',
               'long_text', 'bigstring', 'encrypted', 'percent'],
    email:    ['email', 'mail', 'text', 'string'],
    number:   ['number', 'integer', 'int', 'double', 'float', 'currency', 'decimal',
               'percent', 'text', 'string', 'auto_number', 'autonumber', 'formula'],
    tel:      ['phone', 'phone_number', 'phonenumber', 'mobile', 'mobile_phone',
               'tel', 'telephone', 'text', 'string'],
    date:     ['date', 'datetime', 'date_time', 'timestamp', 'text', 'string'],
    textarea: ['textarea', 'text', 'string', 'long_text', 'longtext', 'bigstring',
               'multiline', 'multi_line', 'description', 'memo', 'note'],
    url:      ['url', 'website', 'link', 'hyperlink', 'text', 'string'],
    select:   ['picklist', 'select', 'dropdown', 'enum', 'text', 'string',
               'lookup', 'reference', 'multiselectpicklist', 'multi_select'],
    radio:    ['picklist', 'select', 'dropdown', 'enum', 'radio',
               'text', 'string', 'boolean'],
    checkbox: ['picklist', 'select', 'checkbox', 'boolean', 'bool',
               'text', 'string', 'multiselectpicklist'],
    password: ['text', 'string', 'password', 'encrypted'],
    file:     ['text', 'string', 'file', 'attachment', 'image', 'fileupload'],
};

// Clearly-typed CRM primitives where a mismatch IS meaningful.
// Anything outside this set is treated as unknown → mapping is allowed.
const STRICT_CRM_TYPES = new Set([
    'email', 'number', 'integer', 'int', 'double', 'float', 'currency',
    'decimal', 'percent', 'date', 'datetime', 'date_time', 'timestamp',
    'boolean', 'bool',
]);

/**
 * Returns true when the form field type is compatible with the CRM field type.
 * Falls back to allowing the mapping when types are unknown/unrecognised.
 */
function isCompatible(formFieldType: string, crmFieldType: string): boolean {
    if (!formFieldType || !crmFieldType) return true;
    const crmLower  = crmFieldType.toLowerCase();
    const formLower = formFieldType.toLowerCase();
    const allowed   = FIELD_TYPE_COMPAT[formLower];
    if (!allowed) return true; // unknown form type — allow

    // Direct keyword match (substring both ways to handle variants like 'phone_number')
    if (allowed.some((t) => crmLower.includes(t) || t.includes(crmLower))) return true;

    // If the CRM type is not a clearly-typed primitive, it's likely a custom/
    // proprietary type — allow the mapping rather than blocking it
    if (!STRICT_CRM_TYPES.has(crmLower)) return true;

    return false;
}

export default function MappingSection() {
    const dispatch = useDispatch();
    const addOnFields = useSelector((state: any) => state.form.addOnFields?.data || state.form.addOnFields || {});
    const [fields, setFields] = useState<{ addonField: string; fromField: string }[]>([]);
    const formFields = Array.isArray(addOnFields.form_fields) ? addOnFields.form_fields : [];
    const providerFields = Array.isArray(addOnFields.provider_fields) ? addOnFields.provider_fields : [];

    // ─── Mismatch dialog state ────────────────────────────────────────────────
    const [mismatchOpen, setMismatchOpen]       = useState(false);
    const [mismatchMsg,  setMismatchMsg]         = useState('');

    // Auto-map on mount
    useEffect(() => {
        if (Array.isArray(providerFields) && providerFields.length && Array.isArray(formFields) && formFields.length) {
            const savedMapping = addOnFields.saved_mapping || [];
            const actualSaved = (Array.isArray(savedMapping) && savedMapping.length > 0 && Array.isArray(savedMapping[0])) ? savedMapping[0] : null;

            const mapped = providerFields.map((pf: any) => {
                let fromFieldValue = "";

                // 1. Try to use saved mapping from DB
                if (actualSaved) {
                    const savedField = actualSaved.find((sf: any) =>
                        sf.label === pf.label || sf.name === (pf.api_name || pf.name)
                    );
                    if (savedField && savedField.mapped_to) {
                        const matchedFF = formFields.find((ff: any) =>
                            ff.name === savedField.mapped_to || ff.label === savedField.mapped_to
                        );
                        fromFieldValue = matchedFF ? (matchedFF.name || matchedFF.label) : "";
                    }
                }

                // 2. Fallback: Auto-map by label
                if (!fromFieldValue) {
                    const matched = formFields.find((ff: any) => ff.label?.toLowerCase() === pf.label?.toLowerCase());
                    fromFieldValue = matched ? (matched.name || matched.label) : "";
                }

                return {
                    addonField: pf.label,
                    fromField: fromFieldValue,
                };
            });
            setFields(mapped);
        }
    }, [addOnFields, formFields, providerFields]);

    // ─── Drag-and-drop with type validation ──────────────────────────────────
    const handleDrop = (e: React.DragEvent<HTMLDivElement>, index: number) => {
        e.preventDefault();
        const value = e.dataTransfer.getData("text/plain") as string;

        // Find the types for both sides
        const crmField   = providerFields[index];
        const crmType    = crmField?.data_type || crmField?.type || crmField?.field_type || '';
        const formField  = formFields.find((ff: any) => (ff.name || ff.label) === value);
        const formType   = formField?.type || 'text';

        if (!isCompatible(formType, crmType)) {
            const crmLabel  = crmField?.label  || providerFields[index]?.name || 'CRM field';
            setMismatchMsg(
                `Cannot map field "${formField?.label || value}" of type "${formType}" ` +
                `to CRM field "${crmLabel}" of type "${crmType || 'unknown'}".`
            );
            setMismatchOpen(true);
            return; // block the mapping
        }

        const updated = [...fields];
        updated[index].fromField = value;
        setFields(updated);
    };

    const handleDragStart = (e: React.DragEvent, ff: any) => {
        e.dataTransfer.setData("text/plain", ff.name || ff.label);
    };

    const handleSave = async () => {
        const formData = new FormData();
        formData.append("action", "smack_ccp_handle_mapping_save");
        formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");
        const mapping = providerFields.map((pf: any, index: number) => {
            const fieldState = fields[index];
            const matchedFormField = formFields.find((ff: any) =>
                (ff.name && ff.name === fieldState?.fromField) || (ff.label && ff.label === fieldState?.fromField)
            );

            return {
                name: pf.api_name || pf.name,
                label: pf.label,
                required: pf.required ?? false,
                mapped_to: matchedFormField?.name || matchedFormField?.label || fieldState?.fromField || ""
            };
        });
        const formType = addOnFields?.form_type;
        formData.append("form_type", formType);
        formData.append("form_id", addOnFields?.id);

        if (formType === 'thirdparty') {
            formData.append("thirdparty_mappings", JSON.stringify(mapping));
        } else {
            formData.append("default_form_mappings", JSON.stringify(mapping));
        }

        try {
            const response = await axios({
                url: smack_ccp_data?.ajax_url,
                method: "post",
                data: formData,
                headers: { "Content-Type": "multipart/form-data" },
            });

            const { success, data } = response.data;

            if (success) {
                dispatch(showNotification({ message: data?.message || "Mapping saved successfully!", severity: 'success' }));

                setTimeout(() => {
                    dispatch(setFormRender(null));
                }, 1500);
            } else {
                dispatch(showNotification({ message: data?.message || "Something went wrong.", severity: 'error' }));
            }
        } catch (error) {
            console.error("Error during AJAX call:", error);
            dispatch(showNotification({ message: "Request failed. Please try again.", severity: 'error' }));
        }
    };

    return (
        <Box sx={{ p: '8px' }}>
            <Paper elevation={0} sx={{ p: 4, borderRadius: '24px', border: '1px solid #f1f2f6', backgroundColor: '#fff', overflow: 'visible' }}>
                <Box sx={{ mb: 4, display: 'flex', alignItems: 'center', gap: 2 }}>
                    <Box sx={{ 
                        width: 40, 
                        height: 40, 
                        borderRadius: '12px', 
                        backgroundColor: '#f8fafc', 
                        display: 'flex', 
                        alignItems: 'center', 
                        justifyContent: 'center',
                        color: '#3858e9',
                        fontWeight: 600,
                        fontSize: '16px',
                        border: '1px solid #eaedf2'
                    }}>
                        3
                    </Box>
                    <Box>
                        <Typography variant="h6" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '16px', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                            Field Mapping
                        </Typography>
                        <Typography variant="caption" sx={{ color: '#50575e', fontSize: '11px' }}>
                            Drag form fields onto CRM field slots. Incompatible field types are blocked automatically.
                        </Typography>
                    </Box>
                </Box>

                {/* Main Mapping Area */}
                <Grid container spacing={4} sx={{ mt: 1 }}>
                    {/* Left Column: Mapping Table */}
                    <Grid size={{ xs: 8.5 }}>
                        <Box sx={{ 
                            display: 'flex', 
                            padding: '16px 24px', 
                            marginBottom: 2, 
                            backgroundColor: '#f8fafc', 
                            borderRadius: '8px', 
                            border: '1px solid #eaedf2' 
                        }}>
                            <Box sx={{ width: '40%' }}>
                                <Typography variant="caption" sx={{ fontWeight: 600, color: '#50575e', fontSize: '11px', textTransform: 'uppercase' , letterSpacing: '0.5px' }}>CRM Field</Typography>
                            </Box>
                            <Box sx={{ width: '60%' }}>
                                <Typography variant="caption" sx={{ fontWeight: 600, color: '#50575e', fontSize: '11px', textTransform: 'uppercase' , letterSpacing: '0.5px' }}>Mapped Form Field</Typography>
                            </Box>
                        </Box>

                        <Box sx={{ 
                            maxHeight: '600px', 
                            overflowY: 'auto', 
                            pr: 1,
                            '&::-webkit-scrollbar': { width: '6px' },
                            '&::-webkit-scrollbar-thumb': { backgroundColor: '#cbd5e1', borderRadius: '10px' }
                        }}>
                            <Box sx={{ display: 'flex', flexDirection: 'column', gap: 1 }}>
                                {Array.isArray(fields) && fields.map((item, index) => {
                                    const crmField = providerFields[index];
                                    const crmType  = crmField?.data_type || crmField?.type || crmField?.field_type || '';
                                    return (
                                        <Box 
                                            key={index} 
                                            sx={{ 
                                                display: 'flex', 
                                                alignItems: 'center',
                                                py: 2, 
                                                px: 3, 
                                                borderRadius: '10px',
                                                transition: 'all 0.2s ease',
                                                '&:hover': { backgroundColor: '#fcfcfe' }
                                            }}
                                        >
                                            <Box sx={{ width: '40%' }}>
                                                <Typography sx={{ fontWeight: 600, color: '#1d2327', fontSize: '13px' }}>
                                                    {item.addonField || '—'}
                                                </Typography>
                                                {crmType && (
                                                    <Typography variant="caption" sx={{ color: '#50575e', fontSize: '11px' }}>
                                                        Type: {crmType}
                                                    </Typography>
                                                )}
                                            </Box>
                                            <Box
                                                sx={{
                                                    width: '60%',
                                                    height: '40px',
                                                    display: 'flex',
                                                    alignItems: 'center',
                                                    justifyContent: 'space-between',
                                                    border: item.fromField ? '1px solid #3858e9' : '1px dashed #cbd5e1',
                                                    borderRadius: '8px',
                                                    px: 2,
                                                    backgroundColor: item.fromField ? '#f8fafc' : '#ffffff',
                                                    transition: 'all 0.2s ease',
                                                    cursor: 'default',
                                                    '&:hover': {
                                                        borderColor: '#3858e9',
                                                        backgroundColor: '#f8fafc'
                                                    }
                                                }}
                                                onDragOver={(e) => e.preventDefault()}
                                                onDrop={(e) => handleDrop(e, index)}
                                            >
                                                {item.fromField ? (
                                                    <>
                                                        <Typography sx={{ fontWeight: 600, color: '#3858e9', fontSize: '13px' }}>{item.fromField}</Typography>
                                                        <Box
                                                            component="span"
                                                            onClick={() => {
                                                                const updated = [...fields];
                                                                updated[index].fromField = "";
                                                                setFields(updated);
                                                            }}
                                                            sx={{
                                                                cursor: 'pointer',
                                                                color: '#999',
                                                                fontSize: 20,
                                                                display: 'flex',
                                                                alignItems: 'center',
                                                                '&:hover': { color: '#ff4d4f' },
                                                            }}
                                                        >
                                                            ×
                                                        </Box>
                                                    </>
                                                ) : (
                                                    <Typography sx={{ color: '#9ca3af', fontSize: '13px', fontStyle: 'italic' }}>Drop form field here</Typography>
                                                )}
                                            </Box>
                                        </Box>
                                    );
                                })}
                            </Box>
                        </Box>
                    </Grid>

                    {/* Right Column: Available Form Fields */}
                    <Grid size={{ xs: 3.5 }}>
                        <Box
                            sx={{
                                borderRadius: '12px',
                                padding: 3,
                                backgroundColor: '#f8fafc',
                                border: '1px solid #eaedf2',
                                height: 'fit-content',
                                maxHeight: '680px',
                                display: 'flex',
                                flexDirection: 'column'
                            }}
                        >
                            <Typography sx={{ fontWeight: 600, color: '#3858e9', mb: 2, fontSize: '11px', textTransform: 'uppercase', letterSpacing: '1px' }}>
                                Available Form Fields
                            </Typography>
                            
                            <Box sx={{ 
                                overflowY: 'auto', 
                                pr: 1,
                                '&::-webkit-scrollbar': { width: '6px' },
                                '&::-webkit-scrollbar-thumb': { backgroundColor: '#cbd5e1', borderRadius: '10px' }
                            }}>
                                <Typography variant="caption" sx={{ color: '#50575e', display: 'block', mb: 3, fontWeight: 500, lineHeight: 1.4 }}>
                                    Drag fields to mapping slots on the left.
                                </Typography>

                                <Stack direction="row" spacing={1} useFlexGap flexWrap="wrap">
                                    {Array.isArray(formFields) && formFields.map((ff: any, index: number) => (
                                        <Chip
                                            key={index}
                                            label={
                                                <Box sx={{ display: 'flex', flexDirection: 'column', alignItems: 'flex-start' }}>
                                                    <span style={{ fontWeight: 600, fontSize: '11px' }}>{ff.name || ff.label}</span>
                                                    {ff.type && (
                                                        <span style={{ fontSize: '10px', color: '#9ca3af' }}>{ff.type}</span>
                                                    )}
                                                </Box>
                                            }
                                            variant="filled"
                                            draggable
                                            onDragStart={(e) => handleDragStart(e, ff)}
                                            sx={{ 
                                                cursor: 'grab', 
                                                height: 'auto',
                                                py: 0.5,
                                                borderRadius: '6px', 
                                                backgroundColor: '#ffffff',
                                                border: '1px solid #eaedf2',
                                                boxShadow: 'none',
                                                '& .MuiChip-label': { px: 1.5 },
                                                '&:hover': { backgroundColor: '#f8fafc', borderColor: '#3858e9' },
                                                '&:active': { cursor: 'grabbing' }
                                            }}
                                        />
                                    ))}
                                </Stack>
                            </Box>
                        </Box>
                    </Grid>
                </Grid>

                <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', py: 4, mt: 4, borderTop: '1px solid #eaedf2' }}>
                    <Button 
                        variant="outlined" 
                        onClick={() => dispatch(setFormRender("AddForm"))}
                        sx={{ 
                            px: 4,
                            height: '40px',
                            fontWeight: 600,
                            fontSize: '13px',
                            borderRadius: '8px', 
                            textTransform: 'none',
                            color: '#50575e',
                            borderColor: '#eaedf2',
                            '&:hover': { borderColor: '#3858e9', color: '#3858e9', backgroundColor: '#f8fafc' }
                        }}
                    >
                        Back to Configuration
                    </Button>
                    <Button 
                        variant="contained" 
                        onClick={handleSave}
                        sx={{ 
                            px: 6,
                            height: '40px',
                            fontWeight: 600,
                            fontSize: '13px',
                            borderRadius: '8px', 
                            textTransform: 'none',
                            backgroundColor: '#3858e9',
                            boxShadow: 'none',
                            '&:hover': { backgroundColor: '#2945ba', boxShadow: 'none' }
                        }}
                    >
                        Save Mapping
                    </Button>
                </Box>
            </Paper>

            {/* ─── Field Type Mismatch Dialog ─────────────────────────────── */}
            <Dialog
                open={mismatchOpen}
                onClose={() => setMismatchOpen(false)}
                maxWidth="sm"
                fullWidth
                PaperProps={{ sx: { borderRadius: '16px', p: 1 } }}
            >
                <DialogTitle sx={{ display: 'flex', alignItems: 'center', gap: 1.5, fontWeight: 800, color: '#d63031', pb: 1 }}>
                    <WarningAmberIcon sx={{ color: '#fdcb6e', fontSize: 28 }} />
                    Field Type Mismatch
                </DialogTitle>
                <DialogContent>
                    <Typography sx={{ color: '#444', lineHeight: 1.7 }}>
                        {mismatchMsg}
                    </Typography>
                    <Typography variant="caption" sx={{ color: '#888', display: 'block', mt: 1.5 }}>
                        Please select a form field whose type is compatible with the target CRM field.
                    </Typography>
                </DialogContent>
                <DialogActions sx={{ px: 3, pb: 2 }}>
                    <Button
                        variant="contained"
                        onClick={() => setMismatchOpen(false)}
                        sx={{
                            px: 4,
                            height: '40px',
                            fontWeight: 600,
                            fontSize: '13px',
                            borderRadius: '8px',
                            textTransform: 'none',
                            backgroundColor: '#3858e9',
                            boxShadow: 'none',
                            '&:hover': { backgroundColor: '#2945ba', boxShadow: 'none' }
                        }}
                    >
                        OK
                    </Button>
                </DialogActions>
            </Dialog>
        </Box>
    );
}
