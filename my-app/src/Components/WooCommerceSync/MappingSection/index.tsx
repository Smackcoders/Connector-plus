import { useEffect, useState } from "react";
import { Grid, Typography, Box, TextField, Chip, Stack, Paper, Button } from "@mui/material";
import { useDispatch, useSelector } from 'react-redux';
import { setWcListRender } from "../../../Store/Slice/woocommerceSlice";
import axios from 'axios';
import { Snackbar, Alert } from '@mui/material';

declare const smack_ccp_data: {
    ajax_url: string;
    nonce: string;
    admin_page_url: string;
    imagePath: string;
    callback_url: string;
} | undefined;

export default function WCMappingSection() {
    const dispatch = useDispatch();
    const addOnFields = useSelector((state: any) => state.wcForm.wcListRender?.data || {});
    const [fields, setFields] = useState<{ addonField: string; fromField: string }[]>([]);
    const formFields = addOnFields.form_fields || [];
    const providerFields = addOnFields.provider_fields || [];
    const defaultMapping = addOnFields.default_mapping_fields || {};
    const [snackOpen, setSnackOpen] = useState(false);
    const [snackMessage, setSnackMessage] = useState('');
    const [snackSeverity, setSnackSeverity] = useState<'success' | 'error'>('success');


    // Auto-map on mount
    useEffect(() => {
        console.log("CCP: WCMappingSection - addOnFields:", addOnFields);
        console.log("CCP: WCMappingSection - providerFields:", providerFields);
        console.log("CCP: WCMappingSection - formFields:", formFields);

        if (providerFields.length && formFields.length) {
            const savedMapping = addOnFields.mapping || {};

            // Dictionary for common CRM fields -> WooCommerce fields
            const synonyms: Record<string, string[]> = {
                'first name': ['billing first name', 'first name'],
                'last name': ['billing last name', 'last name'],
                'full name': ['billing full name', 'billing first name', 'full name'],
                'email': ['billing email', 'email address', 'email'],
                'phone': ['billing phone', 'phone', 'mobile'],
                'mobile': ['billing phone', 'mobile'],
                'company': ['billing company', 'billing company', 'company'],
                'account name': ['billing company', 'company'],
                'street': ['billing address 1', 'address 1', 'street'],
                'mailing street': ['billing address 1', 'address 1'],
                'mailing address': ['billing address 1', 'address 1'],
                'other street': ['shipping address 1', 'address 1'],
                'city': ['billing city', 'city'],
                'mailing city': ['billing city', 'city'],
                'other city': ['shipping city', 'city'],
                'state': ['billing state', 'state'],
                'mailing state': ['billing state', 'state'],
                'other state': ['shipping state', 'state'],
                'zip': ['billing postcode', 'postcode', 'zip code', 'zip'],
                'postal code': ['billing postcode', 'postcode', 'postal code'],
                'mailing zip': ['billing postcode', 'postcode'],
                'other zip': ['shipping postcode', 'postcode'],
                'country': ['billing country', 'country'],
                'mailing country': ['billing country', 'country'],
                'other country': ['shipping country', 'country'],
                'description': ['customer note', 'note', 'cart summary'],
                'note': ['customer note', 'note'],
                'subject': ['cart summary', 'order id'],
                'lead source': ['order status'],
                'order id': ['order id'],
                'total': ['order total'],
            };

            const mapped = providerFields.map((pf: any) => {
                let fromFieldLabel = "";
                
                // 1. Check saved mapping (mapping stores {crm_field_name: wc_field_name})
                const savedWcKey = savedMapping[pf.name];
                if (savedWcKey) {
                    const ff = formFields.find((f: any) => f.name === savedWcKey);
                    if (ff) fromFieldLabel = ff.label;
                }

                // 2. Smart auto-match logic
                if (!fromFieldLabel) {
                    const pLabelLower = pf.label.toLowerCase().trim();

                    // Try direct match
                    let matched = formFields.find((ff: any) => ff.label.toLowerCase().trim() === pLabelLower);
                    
                    // Try without prefixes/suffixes and handle "Mailing" vs "Billing"
                    if (!matched) {
                        const normalizedP = pLabelLower.replace(/^(billing|shipping|mailing|other)\s+/i, '').replace(/\s+(code|id)$/i, '');
                        matched = formFields.find((ff: any) => {
                            const fLabelLower = ff.label.toLowerCase().trim();
                            const normalizedF = fLabelLower.replace(/^(billing|shipping|mailing|other)\s+/i, '').replace(/\s+(code|id)$/i, '');
                            return normalizedF === normalizedP || normalizedF === pLabelLower || fLabelLower === normalizedP;
                        });
                    }

                    // Try synonyms
                    if (!matched) {
                        const targetSyns = synonyms[pLabelLower] || [];
                        matched = formFields.find((ff: any) => targetSyns.includes(ff.label.toLowerCase().trim()));
                    }

                    if (matched) fromFieldLabel = matched.label;
                }

                return {
                    addonField: pf.label,
                    fromField: fromFieldLabel,
                };
            });
            setFields(mapped);
        }
    }, [addOnFields, providerFields.length, formFields.length]);

    const triggerAutoMap = () => {
        const synonyms: Record<string, string[]> = {
            'first name': ['billing first name', 'first name'],
            'last name': ['billing last name', 'last name'],
            'full name': ['billing full name', 'billing first name', 'full name'],
            'email': ['billing email', 'email address', 'email'],
            'phone': ['billing phone', 'phone', 'mobile'],
            'mobile': ['billing phone', 'mobile'],
            'company': ['billing company', 'company'],
            'account name': ['billing company', 'company'],
            'street': ['billing address 1', 'address 1', 'street'],
            'mailing street': ['billing address 1', 'address 1'],
            'mailing address': ['billing address 1', 'address 1'],
            'other street': ['shipping address 1', 'address 1'],
            'city': ['billing city', 'city'],
            'mailing city': ['billing city', 'city'],
            'other city': ['shipping city', 'city'],
            'state': ['billing state', 'state'],
            'mailing state': ['billing state', 'state'],
            'other state': ['shipping state', 'state'],
            'zip': ['billing postcode', 'postcode', 'zip code', 'zip'],
            'postal code': ['billing postcode', 'postcode', 'postal code'],
            'mailing zip': ['billing postcode', 'postcode'],
            'other zip': ['shipping postcode', 'postcode'],
            'country': ['billing country', 'country'],
            'mailing country': ['billing country', 'country'],
            'other country': ['shipping country', 'country'],
            'description': ['customer note', 'note', 'cart summary'],
            'note': ['customer note', 'note'],
            'subject': ['cart summary', 'order id'],
            'lead source': ['order status'],
            'order id': ['order id'],
            'total': ['order total'],
        };

        const mapped = fields.map((field) => {
            // Only map if empty
            if (field.fromField) return field;

            const pLabelLower = field.addonField.toLowerCase().trim();
            
            // 1. Synonym Match
            const targetSyns = synonyms[pLabelLower] || [];
            let matched = formFields.find((ff: any) => targetSyns.includes(ff.label.toLowerCase().trim()));

            // 2. Direct Match
            if (!matched) {
                matched = formFields.find((ff: any) => ff.label.toLowerCase().trim() === pLabelLower);
            }

            // 3. Normalized Match
            if (!matched) {
                const normalizedP = pLabelLower.replace(/^(billing|shipping|mailing|other)\s+/i, '').replace(/\s+(code|id|street|address)$/i, '');
                matched = formFields.find((ff: any) => {
                    const fLabelLower = ff.label.toLowerCase().trim();
                    const normalizedF = fLabelLower.replace(/^(billing|shipping|mailing|other)\s+/i, '').replace(/\s+(code|id|street|address)$/i, '');
                    return normalizedF === normalizedP && normalizedP.length > 2; // avoid too short matches
                });
            }

            return {
                ...field,
                fromField: matched ? matched.label : ""
            };
        });
        setFields(mapped);
    };

    const handleDrop = (e: React.DragEvent<HTMLDivElement>, index: number) => {
        e.preventDefault();
        const value = e.dataTransfer.getData("text/plain") as string; // ✅ cast
        const updated = [...fields];
        updated[index].fromField = value;
        setFields(updated);
    };

    const handleDragStart = (e: React.DragEvent, label: string) => {
        e.dataTransfer.setData("text/plain", label);
    };

    const handleSave = async () => {
        const formData = new FormData();
        formData.append("action", "smack_ccp_save_woocommerce_settings");
        formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");
        
        const mapping: Record<string, string> = {};
        fields.forEach((field) => {
            const providerField = providerFields.find((f: any) => f.label === field.addonField);
            const formField = formFields.find((f: any) => f.label === field.fromField);
            if (providerField && formField) {
                mapping[providerField.name] = formField.name;
            }
        });

        formData.append("mapping", JSON.stringify(mapping));
        if (addOnFields.credentials_id) formData.append("credentials_id", addOnFields.credentials_id);
        if (addOnFields.sync_as) formData.append("sync_as", addOnFields.sync_as);
        if (addOnFields.duplicate_handling) formData.append("duplicate_handling", addOnFields.duplicate_handling);
        if (addOnFields.lead_owner) formData.append("lead_owner", addOnFields.lead_owner);
        if (addOnFields.sync_option) formData.append("sync_option", addOnFields.sync_option);

        try {
            const response = await axios({
                url: smack_ccp_data?.ajax_url,
                method: "post",
                data: formData,
                headers: { "Content-Type": "multipart/form-data" },
            });

            if (response.data?.success) {
                setSnackSeverity('success');
                setSnackMessage(response.data.data?.message || "Mapping saved successfully!");
                setSnackOpen(true);

                // ⏳ Wait 3 seconds before going back
                setTimeout(() => {
                    dispatch(setWcListRender(null));
                }, 3000);
            } else {
                setSnackSeverity('error');
                setSnackMessage(response.data?.data?.message || "Something went wrong.");
                setSnackOpen(true);
            }
        } catch (error) {
            console.error("Error during AJAX call:", error);
            setSnackSeverity('error');
            setSnackMessage("Request failed. Please try again.");
            setSnackOpen(true);
        }
    };

    const handleAddField = () => {
        setFields([...fields, { addonField: '', fromField: '' }]);
    };

    return (
        <Box sx={{ padding: "10px" }}>
            <Box sx={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', mb: 4 }}>
                <Box>
                    <Typography variant="overline" sx={{ fontWeight: 600, color: '#3858e9', fontSize: '13px', lineHeight: 1.4, letterSpacing: '1px', display: 'block', mb: 1.5, textTransform: 'uppercase' }}>
                        Data Pipeline Mapping
                    </Typography>
                    <Typography variant="h5" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '16px', lineHeight: 1.4 , display: 'flex', alignItems: 'center', gap: 1.5 }}>
                        <span style={{ fontSize: '20px' }}>🛒</span> WooCommerce → {addOnFields.sync_as || 'CRM'}
                    </Typography>
                </Box>
                <Button 
                    variant="outlined" 
                    onClick={() => dispatch(setWcListRender(null))}
                    sx={{ 
                        borderRadius: '8px', 
                        textTransform: 'none', 
                        fontWeight: 600, 
                        fontSize: '13px',
                        color: '#50575e', 
                        borderColor: '#eaedf2',
                        '&:hover': { borderColor: '#3858e9', color: '#3858e9', backgroundColor: '#f8fafc' }
                    }}
                >
                    ← Back to Settings
                </Button>
            </Box>

            <Paper elevation={0} sx={{ borderRadius: "12px", p: 4, backgroundColor: "#ffffff", border: "1px solid #eaedf2", boxShadow: "none" }}>
                {/* Table Header */}
                <Box sx={{ 
                    display: "flex", 
                    px: 3, 
                    py: 2, 
                    mb: 3, 
                    backgroundColor: "#f8fafc", 
                    borderRadius: "8px", 
                    border: "1px solid #eaedf2",
                    alignItems: 'center'
                }}>
                    <Box sx={{ width: "40%" }}>
                        <Typography variant="caption" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '13px', textTransform: 'none' , letterSpacing: '0.5px' }}>Destination Field (CRM)</Typography>
                    </Box>
                    <Box sx={{ width: "40%" }}>
                        <Typography variant="caption" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '13px', textTransform: 'none' , letterSpacing: '0.5px' }}>WooCommerce Data Field</Typography>
                    </Box>
                    <Box sx={{ width: "20%", display: 'flex', justifyContent: 'flex-end', gap: 1 }}>
                        <Button size="small" onClick={triggerAutoMap} sx={{ textTransform: 'none', fontWeight: 600, fontSize: '13px', color: '#3858e9', minWidth: 0, px: 1.5, py: 0.5, borderRadius: '8px', border: '1px solid rgba(79, 70, 229, 0.2)', backgroundColor: '#ffffff', '&:hover': { backgroundColor: '#f8fafc' } }}>
                            ✨ Auto
                        </Button>
                        <Button size="small" onClick={() => setFields(fields.map(f => ({ ...f, fromField: "" })))} sx={{ textTransform: 'none', fontWeight: 600, fontSize: '13px', color: '#ef4444', minWidth: 0, px: 1.5, py: 0.5, borderRadius: '8px', border: '1px solid rgba(239, 68, 68, 0.2)', backgroundColor: '#ffffff', '&:hover': { backgroundColor: '#fef2f2' } }}>
                            Clear
                        </Button>
                    </Box>
                </Box>

                <Box sx={{ display: "flex", gap: 4, alignItems: "flex-start" }}>
                    {/* Mapping List */}
                    <Box sx={{ width: "65%" }}>
                        {fields.length > 0 ? (
                            fields.map((item, index) => (
                                <Box 
                                    key={index} 
                                    sx={{ 
                                        display: "flex", 
                                        py: 2.5, 
                                        px: 2, 
                                        borderBottom: "1px solid #eaedf2",
                                        alignItems: 'center',
                                        transition: 'all 0.2s ease',
                                        '&:hover': { backgroundColor: '#f8fafc' }
                                    }}
                                >
                                    <Box sx={{ width: "40%" }}>
                                        <TextField
                                            variant="standard"
                                            placeholder="Enter Field Name"
                                            value={item.addonField}
                                            onChange={(e) => {
                                                const updated = [...fields];
                                                updated[index].addonField = e.target.value;
                                                setFields(updated);
                                            }}
                                            InputProps={{ disableUnderline: !!item.addonField }}
                                            sx={{ 
                                                '& .MuiInputBase-input': { 
                                                    fontSize: '13px', 
                                                    fontWeight: 600, 
                                                    color: '#1d2327',
                                                    padding: '4px 0'
                                                } 
                                            }}
                                        />
                                    </Box>
                                    <Box
                                        sx={{
                                            width: "50%",
                                            display: "flex",
                                            alignItems: "center",
                                            border: item.fromField ? "1.5px solid #cbd5e1" : "1.5px dashed #eaedf2",
                                            borderRadius: '8px',
                                            px: 2,
                                            backgroundColor: item.fromField ? "#f8fafc" : "#ffffff",
                                            minHeight: "40px",
                                            transition: 'all 0.2s ease',
                                            '&:hover': { borderColor: '#3858e9', backgroundColor: '#f8fafc' }
                                        }}
                                        onDragOver={(e) => {
                                            e.preventDefault();
                                            (e.currentTarget as HTMLElement).style.borderColor = '#3858e9';
                                        }}
                                        onDragLeave={(e) => {
                                            (e.currentTarget as HTMLElement).style.borderColor = item.fromField ? "#cbd5e1" : "#eaedf2";
                                        }}
                                        onDrop={(e) => handleDrop(e, index)}
                                    >
                                        {item.fromField ? (
                                            <>
                                                <Chip 
                                                    label={item.fromField} 
                                                    size="small"
                                                    sx={{ 
                                                        borderRadius: '6px', 
                                                        fontWeight: 600, 
                                                        fontSize: '13px',
                                                        backgroundColor: '#ffffff', 
                                                        color: '#3858e9',
                                                        border: '1px solid #cbd5e1'
                                                    }} 
                                                />
                                                <Box
                                                    onClick={() => {
                                                        const updated = [...fields];
                                                        updated[index].fromField = "";
                                                        setFields(updated);
                                                    }}
                                                    sx={{
                                                        cursor: "pointer",
                                                        color: "#ff4d4f",
                                                        ml: 'auto',
                                                        p: 0.5,
                                                        borderRadius: '50%',
                                                        display: 'flex',
                                                        alignItems: 'center',
                                                        justifyContent: 'center',
                                                        '&:hover': { backgroundColor: '#fff1f0' }
                                                    }}
                                                >
                                                    <span style={{ fontSize: '18px' }}>×</span>
                                                </Box>
                                            </>
                                        ) : (
                                            <Typography sx={{ color: "#bbb", fontSize: '13px', fontWeight: 500 }}>Drop field here...</Typography>
                                        )}
                                    </Box>
                                    <Box sx={{ width: '10%', display: 'flex', justifyContent: 'flex-end' }}>
                                        <Button 
                                            size="small" 
                                            color="error" 
                                            onClick={() => setFields(fields.filter((_, i) => i !== index))}
                                            sx={{ minWidth: 0, p: 1, borderRadius: '50%', opacity: 0.5, '&:hover': { opacity: 1, backgroundColor: '#fff1f0' } }}
                                        >
                                            <span style={{ fontSize: '20px' }}>×</span>
                                        </Button>
                                    </Box>
                                </Box>
                            ))
                        ) : (
                            <Box sx={{ p: 6, textAlign: 'center', bgcolor: '#f9f9fb', border: '2px dashed #e0e0e0', borderRadius: '16px' }}>
                                <Typography color="#999" sx={{ fontWeight: 600 }}>No CRM fields detected. Start mapping manually.</Typography>
                                <Button 
                                    variant="contained" 
                                    onClick={handleAddField} 
                                    sx={{ 
                                        mt: 2.5, 
                                        textTransform: 'none', 
                                        borderRadius: '10px', 
                                        fontWeight: 800, 
                                        backgroundColor: '#3858e9' 
                                    }}
                                >
                                    + Add New Mapping Row
                                </Button>
                            </Box>
                        )}
                        <Button 
                            variant="text" 
                            onClick={handleAddField} 
                            sx={{ mt: 3, textTransform: 'none', fontWeight: 600, fontSize: '13px', color: '#3858e9', borderRadius: '8px', '&:hover': { backgroundColor: '#f8fafc' } }}
                        >
                            + Add another field relationship
                        </Button>
                    </Box>

                    {/* Sidebar Fields */}
                    <Box
                        sx={{
                            flex: 1,
                            position: "sticky",
                            top: 100,
                            alignSelf: "flex-start",
                        }}
                    >
                        <Box sx={{ 
                            borderRadius: "12px", 
                            p: 3, 
                            backgroundColor: "#f8fafc", 
                            border: "1px solid #eaedf2",
                            boxShadow: 'none',
                            maxHeight: '65vh',
                            overflowY: 'auto'
                        }}>
                            <Typography sx={{ fontWeight: 600, mb: 2.5, color: "#1d2327", fontSize: '13px', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                                Available Form Data
                            </Typography>
                            <Stack direction="row" spacing={1} useFlexGap flexWrap="wrap">
                                {formFields.map((ff: any, index: number) => (
                                    <Chip
                                        key={index}
                                        label={ff.label}
                                        variant="filled"
                                        draggable
                                        onDragStart={(e) => handleDragStart(e, ff.label)}
                                        sx={{ 
                                            cursor: "grab", 
                                            fontSize: '12px', 
                                            borderRadius: "6px", 
                                            px: 0.5, 
                                            backgroundColor: "#ffffff", 
                                            border: "1px solid #eaedf2",
                                            fontWeight: 600,
                                            color: '#50575e',
                                            transition: 'all 0.2s ease',
                                            '&:hover': { 
                                                backgroundColor: '#ffffff', 
                                                borderColor: '#3858e9', 
                                                color: '#3858e9',
                                                boxShadow: '0 1px 3px rgba(79, 70, 229, 0.1)'
                                            },
                                            '&:active': { cursor: 'grabbing' }
                                        }}
                                    />
                                ))}
                            </Stack>
                            <Box sx={{ mt: 3, p: 2, backgroundColor: '#f8fafc', borderRadius: '8px', border: '1px solid #eaedf2' }}>
                                <Typography variant="caption" sx={{ color: '#3858e9', fontWeight: 600, display: 'block', mb: 0.5, fontSize: '13px' }}>
                                    💡 Pro Tip
                                </Typography>
                                <Typography variant="caption" sx={{ color: '#50575e', lineHeight: 1.4, fontWeight: 500, fontSize: '13px' }}>
                                    Drag field labels from here and drop them into the target boxes to link data.
                                </Typography>
                            </Box>
                        </Box>
                    </Box>
                </Box>

                {/* Footer Controls */}
                <Box sx={{ 
                    display: "flex", 
                    justifyContent: "space-between", 
                    alignItems: 'center',
                    px: 2, 
                    py: 3, 
                    mt: 5, 
                    borderTop: "1px solid #eaedf2" 
                }}>
                    <Typography variant="body2" sx={{ color: '#50575e', fontWeight: 600, fontSize: '13px' }}>
                        {fields.filter(f => f.fromField).length} of {fields.length} mappings active
                    </Typography>
                    
                    <Stack direction="row" spacing={2}>
                        <Button 
                            variant="outlined" 
                            onClick={() => dispatch(setWcListRender(null))}
                            sx={{ 
                                textTransform: 'none', 
                                fontWeight: 600, 
                                fontSize: '13px',
                                borderRadius: '8px', 
                                px: 4,
                                height: '40px',
                                color: '#1d2327',
                                borderColor: '#eaedf2',
                                '&:hover': { borderColor: '#cbd5e1', backgroundColor: '#f8fafc' }
                            }}
                        >
                            Cancel
                        </Button>
                        <Button 
                            variant="contained" 
                            onClick={handleSave} 
                            sx={{ 
                                backgroundColor: '#3858e9', 
                                '&:hover': { backgroundColor: '#2945ba', boxShadow: 'none' }, 
                                textTransform: 'none', 
                                fontWeight: 600, 
                                fontSize: '13px',
                                borderRadius: '8px', 
                                px: 6,
                                height: '40px',
                                boxShadow: 'none'
                            }}
                        >
                            Save Pipeline Mapping
                        </Button>
                    </Stack>
                </Box>
            </Paper>

            <Snackbar
                open={snackOpen}
                autoHideDuration={4000}
                onClose={() => setSnackOpen(false)}
                anchorOrigin={{ vertical: 'top', horizontal: 'right' }}
                sx={{ zIndex: 99999 }}
            >
                <Alert 
                    onClose={() => setSnackOpen(false)} 
                    severity={snackSeverity} 
                    sx={{ borderRadius: '12px', fontWeight: 600, boxShadow: '0 4px 12px rgba(0,0,0,0.1)' }}
                >
                    {snackMessage}
                </Alert>
            </Snackbar>
        </Box>
    );
}
