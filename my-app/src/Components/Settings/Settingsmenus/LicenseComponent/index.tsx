import React, { useState, useEffect } from "react";
import {
    Box, Typography, TextField, Button, Grid,
    Card, CardContent, Divider, Switch, FormControlLabel,
    MenuItem, CircularProgress, Alert, Snackbar, Tooltip, IconButton
} from "@mui/material";
import WorkspacePremiumIcon from '@mui/icons-material/WorkspacePremium';
import SettingsIcon from '@mui/icons-material/Settings';
import axios from "axios";

// From wp_localize_script
declare const smack_ccp_data: {
    ajax_url: string;
    nonce: string;
};

export default function License() {
    const [licenseKey, setLicenseKey] = useState('');
    const [settings, setSettings] = useState({
        log_retention: 30,
        error_email: false,
        sync_mode: 'instant'
    });

    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);

    const [snackState, setSnackState] = useState<{ open: boolean, message: string, severity: 'success' | 'error' }>({
        open: false, message: '', severity: 'success'
    });

    useEffect(() => {
        fetchSettings();
    }, []);

    const fetchSettings = async () => {
        const formData = new FormData();
        formData.append("action", "smack_ccp_get_global_settings");
        formData.append("smack_ccp_nonce", smack_ccp_data.nonce);

        try {
            const resp = await axios.post(smack_ccp_data.ajax_url, formData);
            if (resp.data.success) {
                setSettings(resp.data.data.settings);
                setLicenseKey(resp.data.data.license || '');
            }
        } catch (e) {
            console.error("Failed to fetch settings", e);
        } finally {
            setLoading(false);
        }
    };

    const handleSaveSettings = async () => {
        setSaving(true);
        const formData = new FormData();
        formData.append("action", "smack_ccp_save_global_settings");
        formData.append("smack_ccp_nonce", smack_ccp_data.nonce);
        formData.append("log_retention", settings.log_retention.toString());
        formData.append("error_email", settings.error_email.toString());
        formData.append("sync_mode", settings.sync_mode);

        try {
            const resp = await axios.post(smack_ccp_data.ajax_url, formData);
            if (resp.data.success) {
                showSnack(resp.data.data?.message || "Settings Saved", 'success');
            } else {
                showSnack("Failed to save settings", 'error');
            }
        } catch (e) {
            showSnack("Network Error while saving", 'error');
        } finally {
            setSaving(false);
        }
    };

    const handleActivateKey = async () => {
        if (!licenseKey) return;
        const formData = new FormData();
        formData.append("action", "smack_ccp_activate_license");
        formData.append("nonce", smack_ccp_data.nonce);
        formData.append("license_key", licenseKey);

        try {
            const resp = await axios.post(smack_ccp_data.ajax_url, formData);
            if (resp.data.success) {
                showSnack(resp.data.data?.message || "License Activated!", 'success');
            } else {
                showSnack(resp.data.data || "Invalid License Key", 'error');
            }
        } catch (e) {
            showSnack("Network error during activation", 'error');
        }
    };

    const showSnack = (message: string, severity: 'success' | 'error') => {
        setSnackState({ open: true, message, severity });
    };

    if (loading) {
        return <Box p={4} display="flex" justifyContent="center"><CircularProgress sx={{ color: '#3858e9' }} /></Box>;
    }

    return (
        <Box sx={{ p: 0, display: 'flex', flexDirection: 'column', gap: 4 }}>
            {/* License Settings */}
            {/* <Card elevation={0} sx={{
                borderRadius: '20px',
                border: '1px solid #f0f0f0',
                background: '#ffffff',
                boxShadow: '0 4px 20px rgba(0,0,0,0.03)'
            }}>
                <CardContent sx={{ p: { xs: 2.5, md: 3.5 } }}>
                    <Typography variant="h6" sx={{
                        fontWeight: 800,
                        color: '#2d3436',
                        mb: 3,
                        display: 'flex',
                        alignItems: 'center',
                        gap: 2,
                        fontSize: '1.15rem'
                    }}>
                        <Box sx={{
                            width: 42,
                            height: 42,
                            borderRadius: '12px',
                            background: 'linear-gradient(135deg, #ffd700 0%, #ff8c00 100%)',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            boxShadow: '0 4px 12px rgba(255, 140, 0, 0.2)'
                        }}>
                            <WorkspacePremiumIcon sx={{ color: '#fff', fontSize: '24px' }} />
                        </Box>
                        Premium License Activation
                    </Typography>

                    <Box sx={{ display: 'grid', gridTemplateColumns: { xs: '1fr', lg: '1.2fr 0.8fr' }, gap: 4 }}>
                        <Box>
                            <Typography variant="body2" sx={{ mb: 3, color: '#636e72', lineHeight: 1.7, fontSize: '0.95rem', fontWeight: 500 }}>
                                Activate your PRO license to unlock Premium features: Auto-sync updates, Two-way synchronization, mapping advanced WooCommerce order custom fields, and access to premium form integrations (like Ninja Forms & WPForms).
                            </Typography>

                            <Box display="flex" gap={1.5} alignItems="flex-start" flexDirection={{ xs: 'column', sm: 'row' }}>
                                <TextField
                                    variant="outlined"
                                    size="small"
                                    placeholder="e.g. CCP-A1B2C3D4..."
                                    value={licenseKey}
                                    onChange={(e) => setLicenseKey(e.target.value)}
                                    sx={{
                                        flexGrow: 1,
                                        width: '100%',
                                        '& .MuiOutlinedInput-root': {
                                            borderRadius: '12px',
                                            backgroundColor: '#f8f9fa',
                                            '& fieldset': { borderColor: '#eef0f2' },
                                            '&:hover fieldset': { borderColor: '#3858e9' },
                                            '&.Mui-focused fieldset': { borderColor: '#3858e9', borderWidth: '1.5px' },
                                        }
                                    }}
                                />
                                <Button
                                    variant="contained"
                                    onClick={handleActivateKey}
                                    disabled={!licenseKey}
                                    sx={{
                                        backgroundColor: '#3858e9',
                                        fontWeight: 700,
                                        px: 4,
                                        height: '40px',
                                        borderRadius: '12px',
                                        textTransform: 'none',
                                        boxShadow: '0 4px 14px rgba(56, 88, 233, 0.25)',
                                        '&:hover': {
                                            backgroundColor: '#2d46ba',
                                            boxShadow: '0 6px 18px rgba(56, 88, 233, 0.35)',
                                        },
                                        whiteSpace: 'nowrap',
                                        width: { xs: '100%', sm: 'auto' }
                                    }}
                                >
                                    Activate Key
                                </Button>
                            </Box>
                        </Box>
                        <Box>
                            <Box sx={{
                                p: 2.5,
                                backgroundColor: '#f0f7ff',
                                borderRadius: '16px',
                                border: '1px solid #e1effe',
                                height: '100%',
                                display: 'flex',
                                flexDirection: 'column',
                                justifyContent: 'center'
                            }}>
                                <Typography variant="subtitle2" sx={{ fontWeight: 800, color: '#1a56db', mb: 1.5, display: 'flex', alignItems: 'center', gap: 1 }}>
                                    <Box sx={{ width: 6, height: 6, borderRadius: '50%', backgroundColor: '#1a56db' }} />
                                    Why Go Premium?
                                </Typography>
                                <Box sx={{ display: 'flex', flexDirection: 'column', gap: 1.2 }}>
                                    {[
                                        'Priority Customer Support',
                                        'Map infinite custom fields for users & orders',
                                        'Multi-CRM switching without data loss',
                                        'Periodic background sync engine'
                                    ].map((item, i) => (
                                        <Box key={i} sx={{ display: 'flex', alignItems: 'flex-start', gap: 1.5 }}>
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1a56db" strokeWidth="3" strokeLinecap="round" strokeLinejoin="round">
                                                <polyline points="20 6 9 17 4 12"></polyline>
                                            </svg>
                                            <Typography variant="body2" sx={{ color: '#4b5563', fontWeight: 500, fontSize: '0.85rem' }}>
                                                {item}
                                            </Typography>
                                        </Box>
                                    ))}
                                </Box>
                            </Box>
                        </Box>
                    </Box>
                </CardContent>
            </Card> */}

            {/* Global configurations */}
            <Card elevation={0} sx={{
                borderRadius: '12px',
                border: '1px solid #eaedf2',
                background: '#ffffff',
                boxShadow: 'none'
            }}>
                <CardContent sx={{ p: 4 }}>
                    <Typography variant="h6" sx={{
                        fontWeight: 600,
                        color: '#1d2327',
                        mb: 4,
                        display: 'flex',
                        alignItems: 'center',
                        gap: 1.5,
                        fontSize: '16px'
                    }}>
                        <Box sx={{
                            width: 40,
                            height: 40,
                            borderRadius: '12px',
                            background: '#f8fafc',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center'
                        }}>
                            <SettingsIcon sx={{ color: '#3858e9', fontSize: '20px' }} />
                        </Box>
                        General Plugin Configurations
                    </Typography>

                    <Grid container spacing={4} sx={{ maxWidth: '1000px' }}>
                        <Grid size={{ xs: 12, md: 6 }}>
                            <Typography variant="subtitle2" sx={{ fontWeight: 600, mb: 1, color: '#1d2327', fontSize: '13px' }}>Synchronization Mode</Typography>
                            <TextField
                                select
                                size="small"
                                fullWidth
                                value={settings.sync_mode}
                                onChange={(e) => setSettings({ ...settings, sync_mode: e.target.value })}
                                sx={{
                                    '& .MuiOutlinedInput-root': {
                                        borderRadius: '8px',
                                        backgroundColor: '#ffffff',
                                        fontSize: '13px',
                                        '& fieldset': { borderColor: '#eaedf2' },
                                        '&:hover fieldset': { borderColor: '#cbd5e1' },
                                        '&.Mui-focused fieldset': { borderColor: '#3858e9', borderWidth: '1px' },
                                    }
                                }}
                            >
                                <MenuItem value="instant" sx={{ fontSize: '13px' }}>🔥 Instant (Real-time Submission)</MenuItem>
                                <MenuItem value="scheduled" sx={{ fontSize: '13px' }}>🕒 Scheduled (Background Sync)</MenuItem>
                            </TextField>
                            <Typography variant="caption" sx={{ color: '#50575e', mt: 1, display: 'block', px: 0.5, fontSize: '11px' }}>
                                Instant mode pushes data immediately. Scheduled mode utilizes WP Cron to reduce server delays.
                            </Typography>
                        </Grid>

                        <Grid size={{ xs: 12, md: 6 }}>
                            <Typography variant="subtitle2" sx={{ fontWeight: 600, mb: 1, color: '#1d2327', fontSize: '13px' }}>Log Retention Policy</Typography>
                            <TextField
                                type="number"
                                size="small"
                                fullWidth
                                value={settings.log_retention}
                                onChange={(e) => setSettings({ ...settings, log_retention: parseInt(e.target.value) || 0 })}
                                InputProps={{ inputProps: { min: 1, max: 365 } }}
                                sx={{
                                    '& .MuiOutlinedInput-root': {
                                        borderRadius: '8px',
                                        backgroundColor: '#ffffff',
                                        fontSize: '13px',
                                        '& fieldset': { borderColor: '#eaedf2' },
                                        '&:hover fieldset': { borderColor: '#cbd5e1' },
                                        '&.Mui-focused fieldset': { borderColor: '#3858e9', borderWidth: '1px' },
                                    }
                                }}
                            />
                            <Typography variant="caption" sx={{ color: '#50575e', mt: 1, display: 'block', px: 0.5, fontSize: '11px' }}>
                                Number of days to keep synchronization logs. Helps clean the WordPress database automatically.
                            </Typography>
                        </Grid>

                        <Grid size={{ xs: 12 }}>
                            <Box sx={{
                                p: 2.5,
                                borderRadius: '12px',
                                backgroundColor: '#f8fafc',
                                border: '1px solid #eaedf2'
                            }}>
                                <FormControlLabel
                                    control={
                                        <Switch
                                            color="primary"
                                            checked={settings.error_email}
                                            onChange={(e) => setSettings({ ...settings, error_email: e.target.checked })}
                                            sx={{
                                                '& .MuiSwitch-switchBase.Mui-checked': { color: '#3858e9' },
                                                '& .MuiSwitch-switchBase.Mui-checked + .MuiSwitch-track': { backgroundColor: '#3858e9' }
                                            }}
                                        />
                                    }
                                    label={
                                        <Box sx={{ ml: 1 }}>
                                            <Typography variant="body2" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '14px' }}>Enable Admin Error Notifications</Typography>
                                            <Typography variant="caption" sx={{ color: '#50575e', fontSize: '13px' }}>Sends an email to the site admin whenever a CRM sync connection fails.</Typography>
                                        </Box>
                                    }
                                />
                            </Box>
                        </Grid>

                        <Grid size={{ xs: 12 }}>
                            <Box sx={{ mt: 1, display: 'flex', justifyContent: 'flex-start' }}>
                                <Button
                                    variant="contained"
                                    onClick={handleSaveSettings}
                                    disabled={saving}
                                    sx={{
                                        px: 4,
                                        py: 1.2,
                                        borderRadius: '8px',
                                        textTransform: 'none',
                                        fontWeight: 600,
                                        fontSize: '13px',
                                        backgroundColor: '#3858e9',
                                        boxShadow: 'none',
                                        '&:hover': {
                                            backgroundColor: '#2945ba',
                                            boxShadow: 'none',
                                        },
                                        minWidth: '220px'
                                    }}
                                >
                                    {saving ? <CircularProgress size={20} color="inherit" /> : 'Save Global Settings'}
                                </Button>
                            </Box>
                        </Grid>
                    </Grid>
                </CardContent>
            </Card>

            <Snackbar
                open={snackState.open}
                autoHideDuration={4000}
                onClose={() => setSnackState({ ...snackState, open: false })}
                anchorOrigin={{ vertical: 'top', horizontal: 'right' }}
                sx={{ zIndex: 99999 }}
            >
                <Alert severity={snackState.severity} variant="filled" onClose={() => setSnackState({ ...snackState, open: false })} sx={{ borderRadius: '12px', fontWeight: 600 }}>
                    {snackState.message}
                </Alert>
            </Snackbar>
        </Box>
    );
}
