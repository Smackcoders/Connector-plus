import { useState, useEffect } from 'react';
import { Box, Typography, Card, FormControl, FormControlLabel, Radio, RadioGroup, Button, Switch, Select, MenuItem, Divider, CircularProgress, ToggleButton, ToggleButtonGroup } from '@mui/material';
import axios from 'axios';
import { SelectChangeEvent } from '@mui/material/Select';
import { setWcAddOnFields, setWcListRender } from '../../../Store/Slice/woocommerceSlice';
import { useDispatch } from 'react-redux';
import { Snackbar, Alert } from '@mui/material';

declare const smack_ccp_data: {
    ajax_url: string;
    nonce: string;
    admin_page_url: string;
    imagePath: string;
    callback_url: string;
} | undefined;

export default function WooCommerceSyncForm() {

    const dispatch = useDispatch();
    const [formDataCombined, setFormDataCombined] = useState({
        name: '',
        title: '',
        syncOption: 'CRM_DataBucket',
        Credentials: '',
        credentials_id: '',
        FormList: '',
        form: '',
        module: 'Leads',
        Duplicate: 'Overwrite',
        Lead: 'Admin',
        mandatoryFields: ''
    });

    const [formData, setFormData] = useState(formDataCombined);
    const [credentialsData, setCredentialsData] = useState<{ crm: any[]; helpdesk: any[] }>({
        crm: [],
        helpdesk: []
    });
    const [snackOpen, setSnackOpen] = useState(false);
    const [snackMessage, setSnackMessage] = useState('');
    const [snackSeverity, setSnackSeverity] = useState<'success' | 'error' | 'info'>('success');
    const [loading, setLoading] = useState(false);
    const [syncing, setSyncing] = useState(false);
    const [pageLoading, setPageLoading] = useState(true);

    const handleChange = (e: any) => {
        const { name, value } = e.target;


        setFormDataCombined((prevState) => ({
            ...prevState,
            [name]: value,
        }));

        setFormData((prevState) => ({
            ...prevState,
            [name]: value,
        }));
    };

    const handleSubmit = (e: any) => {
        e.preventDefault();
        console.log('Form Data Combined:', formDataCombined);
    };
    const handleSync = async () => {
        const formData = new FormData();
        formData.append("action", "smack_ccp_get_credentials_by_provider_type");
        formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");

        try {
            const response = await axios({
                url: smack_ccp_data?.ajax_url,
                method: "post",
                data: formData,
                headers: { "Content-Type": "multipart/form-data" },
            });

            if (response.data.success) {
                const data = response.data.data;
                setCredentialsData({
                    crm: data.crm || [],
                    helpdesk: data.helpdesk || []
                });
            }
        } catch (error) {
            console.error("Error during AJAX call:", error);
        }
    };
    const [autoSync, setAutoSync] = useState<'on' | 'off'>('off');

    const handleFetchSettings = async () => {
        const formData = new FormData();
        formData.append("action", "smack_ccp_get_woocommerce_settings");
        formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");

        try {
            const response = await axios({
                url: smack_ccp_data?.ajax_url,
                method: "post",
                data: formData,
                headers: { "Content-Type": "multipart/form-data" },
            });

            if (response.data.success) {
                setAutoSync(response.data.data.auto_sync || 'off');
                setFormData(prev => ({
                    ...prev,
                    credentials_id: response.data.data.credentials_id || prev.credentials_id,
                    module: response.data.data.sync_as || prev.module,
                    Duplicate: response.data.data.duplicate_handling || prev.Duplicate,
                    Lead: response.data.data.lead_owner || prev.Lead,
                    syncOption: response.data.data.sync_option || prev.syncOption
                }));
            }
        } catch (error) {
            console.error("Error fetching WooCommerce settings:", error);
        }
    };

    useEffect(() => {
        console.log("CCP: WooCommerceSyncForm Version 1.0.2 Loaded");
        setSnackMessage("UI Components Updated (1.0.2). Ready to Map.");
        setSnackSeverity('info');
        setSnackOpen(true);
    }, []);

    useEffect(() => {
        const fetchInitialData = async () => {
            setPageLoading(true);
            await handleSync();
            await handleFetchSettings();
            setPageLoading(false);
        };
        fetchInitialData();
    }, []);

    const handleSelectChange = (e: SelectChangeEvent<string>) => {
        const { name, value } = e.target;
        console.log(`handleSelectChange called: ${name} = ${value}`);
        setFormData(prev => {
            const updated = { ...prev, [name]: value };
            console.log('Updated Form Data:', updated);
            return updated;
        });
    };

    const handleSaveSettings = async (silent = false) => {
        if (!formData.credentials_id) {
            if (!silent) {
                setSnackMessage('Please select Credentials before proceeding.');
                setSnackSeverity('error');
                setSnackOpen(true);
            }
            return false;
        }
        if (!formData.module) {
            if (!silent) {
                setSnackMessage('Please select a module to sync as.');
                setSnackSeverity('error');
                setSnackOpen(true);
            }
            return false;
        }

        try {
            const settingsData = new FormData();
            settingsData.append("action", "smack_ccp_save_woocommerce_settings");
            settingsData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");
            settingsData.append("auto_sync", autoSync);
            settingsData.append("credentials_id", formData.credentials_id);
            settingsData.append("sync_as", formData.module);
            settingsData.append("duplicate_handling", formData.Duplicate);
            settingsData.append("lead_owner", formData.Lead);
            settingsData.append("sync_option", formData.syncOption);
            await axios({ url: smack_ccp_data?.ajax_url, method: "post", data: settingsData, headers: { "Content-Type": "multipart/form-data" } });

            if (!silent) {
                setSnackMessage('Settings saved successfully.');
                setSnackSeverity('success');
                setSnackOpen(true);
            }
            return true;
        } catch (error) {
            console.error("Error saving WooCommerce sync settings:", error);
            if (!silent) {
                setSnackMessage('Error saving settings. Please try again.');
                setSnackSeverity('error');
                setSnackOpen(true);
            }
            return false;
        }
    };

    const handleManualSync = async (offset = 0) => {
        if (offset === 0) {
            const saved = await handleSaveSettings(true);
            if (!saved) return;
        }

        const formDataData = new FormData();
        formDataData.append("action", "ccp_manual_woocommerce_sync");
        formDataData.append("securekey", smack_ccp_data?.nonce || "");
        formDataData.append("offset", offset.toString());

        setSyncing(true);
        setSnackMessage(`Syncing batch (Offset: ${offset})...`);
        setSnackSeverity('info');
        setSnackOpen(true);

        try {
            const resp = await axios({
                url: smack_ccp_data?.ajax_url,
                method: "post",
                data: formDataData,
                headers: { "Content-Type": "multipart/form-data" },
            });

            if (resp.data.success) {
                const { message, offset: nextOffset, done } = resp.data.data;
                setSnackMessage(message);
                setSnackSeverity('success');
                setSnackOpen(true);

                if (!done && nextOffset > offset) {
                    // Automatically trigger next batch after a short delay
                    setTimeout(() => handleManualSync(nextOffset), 1000);
                } else if (done) {
                    setSnackMessage("All orders synced successfully.");
                    setSyncing(false);
                }
            } else {
                setSnackMessage(resp.data.data?.message || "Manual sync failed.");
                setSnackSeverity('error');
                setSnackOpen(true);
                setSyncing(false);
            }
        } catch (error) {
            console.error("Error during manual sync:", error);
            setSnackMessage("AJAX error during manual sync.");
            setSnackSeverity('error');
            setSnackOpen(true);
            setSyncing(false);
        }
    };

    const handleSave = async () => {
        if (!formData.credentials_id) {
            setSnackMessage('Please select Credentials before proceeding.');
            setSnackSeverity('error');
            setSnackOpen(true);
            return;
        }
        if (!formData.module) {
            setSnackMessage('Please select a module to sync as.');
            setSnackSeverity('error');
            setSnackOpen(true);
            return;
        }

        try {
            setLoading(true);
            // 1. Save auto-sync status and configuration
            const settingsData = new FormData();
            settingsData.append("action", "smack_ccp_save_woocommerce_settings");
            settingsData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");
            settingsData.append("auto_sync", autoSync);
            settingsData.append("credentials_id", formData.credentials_id);
            settingsData.append("sync_as", formData.module);
            settingsData.append("duplicate_handling", formData.Duplicate);
            settingsData.append("lead_owner", formData.Lead);
            settingsData.append("sync_option", formData.syncOption);
            await axios({ url: smack_ccp_data?.ajax_url, method: "post", data: settingsData, headers: { "Content-Type": "multipart/form-data" } });

            // 2. Fetch WooCommerce billing fields + saved mapping
            const wcSettingsData = new FormData();
            wcSettingsData.append("action", "smack_ccp_get_woocommerce_settings");
            wcSettingsData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");
            const wcResp = await axios({ url: smack_ccp_data?.ajax_url, method: "post", data: wcSettingsData, headers: { "Content-Type": "multipart/form-data" } });

            const wc_form_fields = wcResp.data?.data?.form_fields || [];
            const saved_mapping = wcResp.data?.data?.mapping || {};

            // 3. Fetch CRM provider fields using the existing working AJAX action
            const providerData = new FormData();
            providerData.append("action", "smack_ccp_retrieve_provider_fields");
            providerData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");
            providerData.append("credentials_id", formData.credentials_id);
            providerData.append("form_type", "custom");          // avoid default_lead / default_contact branch
            providerData.append("module_type", formData.module); // Leads / Contacts / Opportunities

            const providerResp = await axios({ url: smack_ccp_data?.ajax_url, method: "post", data: providerData, headers: { "Content-Type": "multipart/form-data" } });

            if (!providerResp.data?.success) {
                const errorMsg = providerResp.data?.data?.message || "Failed to retrieve CRM fields.";
                setSnackMessage(errorMsg);
                setSnackSeverity('error');
                setSnackOpen(true);
                setLoading(false);
                return;
            }

            const provider_fields = providerResp.data?.data?.provider_fields || [];

            setSnackMessage('Settings saved. Loading mapping...');
            setSnackSeverity('success');
            setSnackOpen(true);

            dispatch(setWcListRender({
                name: "WcMappingSection",
                data: {
                    form_fields: wc_form_fields,
                    provider_fields: Array.isArray(provider_fields) ? provider_fields : [],
                    mapping: saved_mapping,
                    id: 'woocommerce_sync',
                    credentials_id: formData.credentials_id,
                    sync_as: formData.module,
                    duplicate_handling: formData.Duplicate,
                    lead_owner: formData.Lead,
                    sync_option: formData.syncOption
                }
            }));

        } catch (error) {
            console.error("Error saving WooCommerce sync settings:", error);
            setSnackMessage('Error saving settings. Please try again.');
            setSnackSeverity('error');
            setSnackOpen(true);
        } finally {
            setLoading(false);
        }
    };

    if (pageLoading) {
        return (
            <Box sx={{ display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', minHeight: '400px', gap: 2 }}>
                <div style={{ width: '50px', height: '50px', border: '5px solid #f3f3f3', borderTop: '5px solid #30599F', borderRadius: '50%', animation: 'spin 1s linear infinite' }} />
                <Typography variant="h6" color="#30599F" fontWeight="600">Navigating & Loading Data...</Typography>
                <Typography variant="body2" color="text.secondary">Fetching real-time configurations via AJAX...</Typography>
                <style>
                    {`@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }`}
                </style>
            </Box>
        );
    }

    return (
        <Box component="form" onSubmit={handleSubmit} sx={{ padding: '0px' }}>
            <Alert
                severity="info"
                sx={{
                    mb: 4,
                    borderRadius: '12px',
                    backgroundColor: '#ffffff',
                    border: '1px solid #eaedf2',
                    color: '#1d2327',
                    fontSize: '13px',
                    '& .MuiAlert-icon': { color: '#3858e9' }
                }}
            >
                <strong style={{ fontWeight: 600 }}>WooCommerce Sync:</strong> Synchronize your shop customers with your {formData.syncOption === 'Helpdesk_DataBucket' ? 'Helpdesk' : 'CRM'} automatically. Configure your settings below and map the fields.
            </Alert>

            <Card elevation={0} sx={{
                padding: '32px',
                borderRadius: '12px',
                border: '1px solid #eaedf2',
                backgroundColor: '#ffffff'
            }}>
                {/* 1. Sync Destination */}
                <Box sx={{ mb: 5 }}>
                    <Typography variant="overline" sx={{ fontWeight: 600, color: '#3858e9', letterSpacing: '1px', display: 'block', mb: 1.5, fontSize: '13px', textTransform: 'uppercase' }}>
                        1. Sync Pipeline Destination
                    </Typography>
                    <Typography variant="body2" sx={{ mb: 2.5, color: '#50575e', fontWeight: 500, fontSize: '13px' }}>Select the target system where WooCommerce data should be pushed.</Typography>

                    <ToggleButtonGroup
                        value={formData.syncOption}
                        exclusive
                        onChange={(e, newValue) => {
                            if (newValue !== null) {
                                setFormDataCombined((prev) => ({ ...prev, syncOption: newValue }));
                                setFormData((prev) => ({ ...prev, syncOption: newValue }));
                            }
                        }}
                        sx={{
                            backgroundColor: '#f8fafc',
                            p: 0.5,
                            borderRadius: '8px',
                            border: '1px solid #eaedf2',
                            '& .MuiToggleButton-root': {
                                border: 'none',
                                borderRadius: '6px !important',
                                px: 3,
                                py: 1,
                                textTransform: 'none',
                                fontWeight: 600,
                                fontSize: '13px',
                                color: '#50575e',
                                '&.Mui-selected': {
                                    backgroundColor: '#ffffff',
                                    color: '#3858e9',
                                    boxShadow: '0 1px 3px rgba(0,0,0,0.05)',
                                    border: '1px solid #eaedf2',
                                    '&:hover': { backgroundColor: '#ffffff', color: '#3858e9' }
                                },
                                '&:hover': { backgroundColor: '#f1f5f9', color: '#1d2327' }
                            }
                        }}
                    >
                        <ToggleButton value="CRM_DataBucket">CRM & Data Bucket</ToggleButton>
                        <ToggleButton value="Helpdesk_DataBucket">Helpdesk & Data Bucket</ToggleButton>
                    </ToggleButtonGroup>
                </Box>

                <Divider sx={{ my: 4, borderColor: '#eaedf2' }} />

                {/* 2. Synchronization Settings */}
                <Box sx={{ mb: 5 }}>
                    <Typography variant="overline" sx={{ fontWeight: 600, color: '#3858e9', letterSpacing: '1px', display: 'block', mb: 2, fontSize: '13px', textTransform: 'uppercase' }}>
                        2. Detailed Configuration
                    </Typography>

                    <Box sx={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 3, mb: 3 }}>
                        <Box>
                            <Typography variant="caption" sx={{ fontWeight: 600, color: '#1d2327', mb: 1, display: 'block', ml: 0.5, fontSize: '13px' }}>
                                Connection Credentials
                            </Typography>
                            <FormControl fullWidth>
                                <Select
                                    name="credentials_id"
                                    value={formData.credentials_id}
                                    onChange={(e) => {
                                        const selectedId = e.target.value;
                                        const sourceList = formData.syncOption.startsWith('CRM') ? credentialsData.crm : credentialsData.helpdesk;
                                        const selectedItem = sourceList.find((item) => item.id === selectedId);
                                        setFormData((prev) => ({
                                            ...prev,
                                            Credentials: selectedItem?.name.replace(/\\+"/g, '"') || '',
                                            credentials_id: selectedId,
                                        }));
                                    }}
                                    sx={{
                                        height: '45px',
                                        borderRadius: '12px',
                                        backgroundColor: '#fcfcfc',
                                        '& .MuiOutlinedInput-notchedOutline': { borderColor: '#e0e0e0' },
                                        '&:hover .MuiOutlinedInput-notchedOutline': { borderColor: '#3858e9' },
                                        '& .MuiInputBase-input': { border: 'none !important', boxShadow: 'none !important', outline: 'none !important' }
                                    }}
                                    displayEmpty
                                >
                                    {(formData.syncOption.startsWith('CRM') ? credentialsData.crm : credentialsData.helpdesk).length === 0 ? (
                                        <MenuItem disabled value="">No connections found</MenuItem>
                                    ) : (
                                        (formData.syncOption.startsWith('CRM') ? credentialsData.crm : credentialsData.helpdesk).map((item) => (
                                            <MenuItem key={item.id} value={item.id} sx={{ fontWeight: 600 }}>
                                                {item.name.replace(/\\+"/g, '"')}
                                            </MenuItem>
                                        ))
                                    )}
                                </Select>
                            </FormControl>
                        </Box>

                        <Box>
                            <Typography variant="caption" sx={{ fontWeight: 600, color: '#1d2327', mb: 1, display: 'block', ml: 0.5, fontSize: '13px' }}>
                                Sync Customers As
                            </Typography>
                            <FormControl fullWidth>
                                <Select
                                    name="module"
                                    value={formData.module || (formData.syncOption === 'Helpdesk_DataBucket' ? 'Tickets' : 'Leads')}
                                    onChange={(e) => setFormData(prev => ({ ...prev, module: e.target.value }))}
                                    sx={{
                                        height: '40px',
                                        borderRadius: '8px',
                                        backgroundColor: '#ffffff',
                                        fontSize: '13px',
                                        '& .MuiOutlinedInput-notchedOutline': { borderColor: '#eaedf2' },
                                        '&:hover .MuiOutlinedInput-notchedOutline': { borderColor: '#cbd5e1' },
                                        '&.Mui-focused .MuiOutlinedInput-notchedOutline': { borderColor: '#3858e9', borderWidth: '1px' },
                                    }}
                                >
                                    {formData.syncOption === 'Helpdesk_DataBucket' ? (
                                        <MenuItem value="Tickets" sx={{ fontWeight: 600 }}>Tickets</MenuItem>
                                    ) : (
                                        [
                                            <MenuItem key="Leads" value="Leads" sx={{ fontWeight: 600 }}>Leads</MenuItem>,
                                            <MenuItem key="Contacts" value="Contacts" sx={{ fontWeight: 600 }}>Contacts</MenuItem>,
                                            <MenuItem key="Opportunities" value="Opportunities" sx={{ fontWeight: 600 }}>Opportunities</MenuItem>
                                        ]
                                    )}
                                </Select>
                            </FormControl>
                        </Box>

                        <Box>
                            <Typography variant="caption" sx={{ fontWeight: 600, color: '#1d2327', mb: 1, display: 'block', ml: 0.5, fontSize: '13px' }}>
                                Duplicate Strategy
                            </Typography>
                            <FormControl fullWidth>
                                <Select
                                    name="Duplicate"
                                    value={formData.Duplicate}
                                    onChange={handleSelectChange}
                                    sx={{
                                        height: '40px',
                                        borderRadius: '8px',
                                        backgroundColor: '#ffffff',
                                        fontSize: '13px',
                                        '& .MuiOutlinedInput-notchedOutline': { borderColor: '#eaedf2' },
                                        '&:hover .MuiOutlinedInput-notchedOutline': { borderColor: '#cbd5e1' },
                                        '&.Mui-focused .MuiOutlinedInput-notchedOutline': { borderColor: '#3858e9', borderWidth: '1px' },
                                    }}
                                >
                                    <MenuItem value="Overwrite" sx={{ fontWeight: 600 }}>Overwrite Existing</MenuItem>
                                    <MenuItem value="Ignore" sx={{ fontWeight: 600 }}>Skip / Ignore Match</MenuItem>
                                    <MenuItem value="Create New" sx={{ fontWeight: 600 }}>Always Create New</MenuItem>
                                </Select>
                            </FormControl>
                        </Box>

                        <Box>
                            <Typography variant="caption" sx={{ fontWeight: 600, color: '#1d2327', mb: 1, display: 'block', ml: 0.5, fontSize: '13px' }}>
                                Default Record Assignee
                            </Typography>
                            <FormControl fullWidth>
                                <Select
                                    name="Lead"
                                    value={formData.Lead}
                                    onChange={handleSelectChange}
                                    sx={{
                                        height: '40px',
                                        borderRadius: '8px',
                                        backgroundColor: '#ffffff',
                                        fontSize: '13px',
                                        '& .MuiOutlinedInput-notchedOutline': { borderColor: '#eaedf2' },
                                        '&:hover .MuiOutlinedInput-notchedOutline': { borderColor: '#cbd5e1' },
                                        '&.Mui-focused .MuiOutlinedInput-notchedOutline': { borderColor: '#3858e9', borderWidth: '1px' },
                                    }}
                                >
                                    <MenuItem value="Admin" sx={{ fontWeight: 600 }}>Administrator</MenuItem>
                                    <MenuItem value="Sales Team" sx={{ fontWeight: 600 }}>Sales Department</MenuItem>
                                    <MenuItem value="Support" sx={{ fontWeight: 600 }}>Support Team</MenuItem>
                                </Select>
                            </FormControl>
                        </Box>
                    </Box>
                </Box>

                <Divider sx={{ my: 4, borderColor: '#eaedf2' }} />

                {/* 3. Sync Method */}
                <Box sx={{ mb: 4 }}>
                    <Typography variant="overline" sx={{ fontWeight: 600, color: '#3858e9', letterSpacing: '1px', display: 'block', mb: 2, fontSize: '13px', textTransform: 'uppercase' }}>
                        3. Synchronization Controls
                    </Typography>

                    <Box sx={{
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        backgroundColor: '#f8fafc',
                        p: 3,
                        borderRadius: '12px',
                        border: '1px solid #eaedf2'
                    }}>
                        <ToggleButtonGroup
                            value={autoSync === 'on' ? 'auto' : 'manual'}
                            exclusive
                            onChange={async (e, newValue) => {
                                if (newValue !== null) {
                                    const val = newValue === 'auto' ? 'on' : 'off';
                                    setAutoSync(val);
                                    if (formData.credentials_id && formData.module) {
                                        try {
                                            const settingsData = new FormData();
                                            settingsData.append("action", "smack_ccp_save_woocommerce_settings");
                                            settingsData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");
                                            settingsData.append("auto_sync", val);
                                            settingsData.append("credentials_id", formData.credentials_id);
                                            settingsData.append("sync_as", formData.module);
                                            settingsData.append("duplicate_handling", formData.Duplicate);
                                            settingsData.append("lead_owner", formData.Lead);
                                            settingsData.append("sync_option", formData.syncOption);
                                            await axios({ url: smack_ccp_data?.ajax_url, method: "post", data: settingsData, headers: { "Content-Type": "multipart/form-data" } });
                                            setSnackMessage(`Sync mode changed to ${newValue.toUpperCase()}`);
                                            setSnackSeverity('success');
                                            setSnackOpen(true);
                                        } catch (err) { console.error(err); }
                                    } else if (newValue === 'auto') {
                                        setSnackMessage('Configure credentials and module before enabling auto-sync.');
                                        setSnackSeverity('info');
                                        setSnackOpen(true);
                                    }
                                }
                            }}
                            sx={{
                                backgroundColor: '#ffffff',
                                p: 0.5,
                                borderRadius: '8px',
                                border: '1px solid #eaedf2',
                                '& .MuiToggleButton-root': {
                                    border: 'none',
                                    borderRadius: '6px !important',
                                    px: 4,
                                    py: 1,
                                    textTransform: 'none',
                                    fontWeight: 600,
                                    fontSize: '13px',
                                    color: '#50575e',
                                    '&.Mui-selected': {
                                        backgroundColor: '#3858e9',
                                        color: '#ffffff',
                                        boxShadow: 'none',
                                        '&:hover': { backgroundColor: '#2945ba', color: '#ffffff' }
                                    },
                                    '&:hover': { backgroundColor: '#f1f5f9', color: '#1d2327' }
                                }
                            }}
                        >
                            <ToggleButton value="manual">Manual Batch Sync</ToggleButton>
                            <ToggleButton value="auto">Automatic Real-time Sync</ToggleButton>
                        </ToggleButtonGroup>
                    </Box>

                    <Box sx={{ display: 'flex', justifyContent: 'flex-end', mt: 5, gap: 2 }}>
                        <Button
                            variant="outlined"
                            disabled={syncing}
                            onClick={() => handleManualSync(0)}
                            sx={{
                                textTransform: 'none',
                                borderRadius: '8px',
                                fontWeight: 600,
                                fontSize: '13px',
                                height: '40px',
                                px: 3,
                                borderColor: '#eaedf2',
                                color: '#1d2327',
                                '&:hover': { borderColor: '#3858e9', color: '#3858e9', backgroundColor: '#f8fafc' }
                            }}
                            startIcon={syncing ? <CircularProgress size={16} sx={{ color: '#3858e9' }} /> : null}
                        >
                            {syncing ? 'Processing Orders...' : 'Sync Current Orders Now ↻'}
                        </Button>
                        <Button
                            variant="outlined"
                            onClick={() => handleSaveSettings()}
                            sx={{
                                textTransform: 'none',
                                borderRadius: '8px',
                                fontWeight: 600,
                                fontSize: '13px',
                                height: '40px',
                                px: 3,
                                borderColor: '#eaedf2',
                                color: '#1d2327',
                                '&:hover': { borderColor: '#3858e9', color: '#3858e9', backgroundColor: '#f8fafc' }
                            }}
                        >
                            Save Settings
                        </Button>
                        <Button
                            variant="contained"
                            disabled={loading}
                            onClick={handleSave}
                            sx={{
                                textTransform: 'none',
                                borderRadius: '8px',
                                px: 4,
                                height: '40px',
                                fontWeight: 600,
                                fontSize: '13px',
                                backgroundColor: '#3858e9',
                                boxShadow: 'none',
                                '&:hover': { backgroundColor: '#2945ba', boxShadow: 'none' }
                            }}
                        >
                            {loading ? 'Processing...' : 'Configuration Mapping →'}
                        </Button>
                    </Box>
                </Box>
            </Card>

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