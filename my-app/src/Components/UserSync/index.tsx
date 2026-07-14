import { useState, useEffect } from 'react';
import { Box, Typography, Card, FormControl, Select, MenuItem, FormControlLabel, Radio, Button, Switch, Alert, Divider, RadioGroup, Snackbar, CircularProgress, ToggleButton, ToggleButtonGroup } from '@mui/material';
import axios from 'axios';
import { useDispatch } from 'react-redux';
import { setUserSyncBucket } from '../../Store/Slice/configurationSlice';
import UserMappingSection from './UserMappingSection';

declare const smack_ccp_data: { ajax_url: string; nonce: string; } | undefined;

export default function UserSync() {
    const dispatch = useDispatch();
    const [crmList, setCrmList] = useState<any[]>([]);
    const [showMapping, setShowMapping] = useState(false);
    const [formData, setFormData] = useState({
        pluginField: '',
        syncOption: 'CRM_DataBucket' as 'CRM_DataBucket' | 'Helpdesk_DataBucket',
        selectedCrm: '',
        syncUserAs: 'Leads',
        duplicateOption: 'update',
        leadOwner: 'Admin'
    });
    const [autoSync, setAutoSync] = useState(false);
    const [snackOpen, setSnackOpen] = useState(false);
    const [snackMessage, setSnackMessage] = useState("");
    const [snackSeverity, setSnackSeverity] = useState<"success" | "error" | "info">("success");
    const [pageLoading, setPageLoading] = useState(true);
    const [modules, setModules] = useState<any[]>([]);
    const [loadingModules, setLoadingModules] = useState(false);
    const [syncing, setSyncing] = useState(false);
    const [syncProgress, setSyncProgress] = useState({ current: 0, total: 0 });

    useEffect(() => {
        const initData = async () => {
            setPageLoading(true);
            await fetchCredentials(formData.syncOption);
            await fetchSyncSettings();
            setPageLoading(false);
        };
        initData();
    }, []);

    useEffect(() => {
        if (!pageLoading) {
            fetchCredentials(formData.syncOption);
        }
    }, [formData.syncOption]);

    const handleManualSync = async () => {
        if (!formData.selectedCrm) {
            setSnackMessage("Please select a CRM first.");
            setSnackSeverity("error");
            setSnackOpen(true);
            return;
        }

        setSyncing(true);
        setSyncProgress({ current: 0, total: 0 });
        setSnackMessage("Synchronization started...");
        setSnackSeverity("info");
        setSnackOpen(true);

        let offset = 0;
        let hasMore = true;
        const limit = 10; // Process 10 users at a time for better stability

        try {
            while (hasMore) {
                const formDataObj = new FormData();
                formDataObj.append("action", "ccp_manual_user_sync");
                formDataObj.append("credentials_id", formData.selectedCrm);
                formDataObj.append("sync_user_as", formData.syncUserAs);
                formDataObj.append("securekey", smack_ccp_data?.nonce || "");
                formDataObj.append("offset", offset.toString());
                formDataObj.append("limit", limit.toString());

                const resp = await axios.post(smack_ccp_data?.ajax_url || "", formDataObj);
                
                if (resp.data?.success) {
                    if (resp.data.data?.message === 'No more users to sync' || (resp.data.data?.count === 0)) {
                        hasMore = false;
                    } else {
                        offset += limit;
                        setSyncProgress(prev => ({ ...prev, current: offset }));
                        // If it's a specific success but no more users returned
                        if (resp.data.data?.is_last_batch) {
                            hasMore = false;
                        }
                    }
                } else {
                    throw new Error(resp.data?.data?.message || resp.data?.message || "Batch failed");
                }
            }
            setSnackMessage("All users processed successfully!");
            setSnackSeverity("success");
            setSnackOpen(true);
        } catch (error: any) {
            console.error("Manual sync error:", error);
            setSnackMessage(error.message || "A network error occurred during sync.");
            setSnackSeverity("error");
            setSnackOpen(true);
        } finally {
            setSyncing(false);
        }
    };

    const fetchSyncSettings = async () => {
        const formDataObj = new FormData();
        formDataObj.append("action", "smack_ccp_get_sync_settings");
        formDataObj.append("securekey", smack_ccp_data?.nonce || "");

        try {
            const response = await axios.post(smack_ccp_data?.ajax_url || "", formDataObj);
            if (response.data?.success) {
                setAutoSync(response.data.data.auto_sync === '1');
            }
        } catch (error) {
            console.error("Error fetching sync settings:", error);
        }
    };

    const fetchCredentials = async (syncOption: string) => {
        const type = syncOption === 'Helpdesk_DataBucket' ? 'helpdesk' : 'crm';
        const formDataObj = new FormData();
        formDataObj.append("action", "smack_ccp_get_credentials");
        formDataObj.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");
        formDataObj.append("type", type);
        formDataObj.append("status", "active");

        try {
            const response = await axios.post(smack_ccp_data?.ajax_url || "", formDataObj);
            if (response.data?.success && Array.isArray(response.data.data)) {
                setCrmList(response.data.data);
            }
        } catch (error) {
            console.error("Error fetching CRM list:", error);
        }
    };

    const fetchModules = async (crmId: string) => {
        if (!crmId) return;
        setLoadingModules(true);
        const formDataObj = new FormData();
        formDataObj.append("action", "smack_ccp_get_modules_by_provider");
        formDataObj.append("credential_id", crmId);
        formDataObj.append("securekey", smack_ccp_data?.nonce || "");

        try {
            const resp = await axios.post(smack_ccp_data?.ajax_url || "", formDataObj);
            if (resp.data?.success && Array.isArray(resp.data.data)) {
                setModules(resp.data.data);
                if (resp.data.data.length > 0) {
                    // Pre-select the first module (e.g. Lead or Contact for Salesforce)
                    setFormData(prev => ({ ...prev, syncUserAs: resp.data.data[0].api_name }));
                }
            } else {
                setModules([]);
                const errorMsg = resp.data?.data || resp.data?.message || "Could not find modules";
                setSnackMessage(errorMsg);
                setSnackSeverity("error");
                setSnackOpen(true);
            }

        } catch (error) {
            console.error("Error fetching modules:", error);
        }
        setLoadingModules(false);
    };

    const handleChange = (e: any) => {
        const { name, value } = e.target;
        setFormData((prev) => ({ ...prev, [name]: value }));
        if (name === 'syncOption') {
            setFormData((prev) => ({ ...prev, selectedCrm: '' }));
            setModules([]);
            dispatch(setUserSyncBucket(value));
        }
        if (name === 'selectedCrm') {
            fetchModules(value);
        }
    };

    const handleToggleAutoSync = async (e: React.ChangeEvent<HTMLInputElement>) => {
        const newValue = e.target.checked;
        setAutoSync(newValue);

        const formDataObj = new FormData();
        formDataObj.append("action", "smack_ccp_save_sync_settings");
        formDataObj.append("auto_sync", newValue ? '1' : '0');
        formDataObj.append("securekey", smack_ccp_data?.nonce || "");

        try {
            await axios.post(smack_ccp_data?.ajax_url || "", formDataObj);
        } catch (error) {
            console.error("Error saving sync settings:", error);
        }
    };

    if (showMapping) {
        return (
            <UserMappingSection
                onBack={() => setShowMapping(false)}
                selectedCrm={formData.selectedCrm}
                syncUserAs={formData.syncUserAs}
            />
        );
    }

    if (pageLoading) {
        return (
            <Box sx={{ display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', minHeight: '400px', gap: 2 }}>
                <CircularProgress size={50} thickness={5} sx={{ color: '#3858e9' }} />
                <Typography variant="h6" color="#3858e9" fontWeight="600">Loading Configuration...</Typography>
                <Typography variant="body2" color="text.secondary">Fetching credentials and sync settings...</Typography>
            </Box>
        );
    }

    return (
        <Box component="form" sx={{ padding: '0px' }}>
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
                <strong style={{ fontWeight: 600 }}>User Sync:</strong> Effortlessly bridge the gap between WordPress and your {formData.syncOption === 'Helpdesk_DataBucket' ? 'Helpdesk' : 'CRM'}. Sync users in real-time or via manual batch processing.
            </Alert>

            <Card elevation={0} sx={{ 
                padding: '32px', 
                borderRadius: '12px', 
                border: '1px solid #eaedf2',
                backgroundColor: '#ffffff'
            }}>
                {/* 1. Field Selection */}
                <Box sx={{ mb: 5 }}>
                    <Typography variant="overline" sx={{ fontWeight: 600, color: '#3858e9', fontSize: '13px', letterSpacing: '1px', display: 'block', mb: 1.5, textTransform: 'uppercase' }}>
                        1. Data Source Profile
                    </Typography>
                    <Typography variant="body2" sx={{ mb: 2.5, color: '#50575e', fontWeight: 500, fontSize: '13px' }}>Choose the field provider for your WordPress user data.</Typography>
                    <FormControl sx={{ width: '100%', maxWidth: '300px' }}>
                        <Select
                            name="pluginField"
                            value={formData.pluginField}
                            onChange={handleChange}
                            sx={{ 
                                height: '40px', 
                                borderRadius: '8px',
                                backgroundColor: '#ffffff',
                                fontSize: '13px',
                                '& .MuiOutlinedInput-notchedOutline': { borderColor: '#eaedf2' },
                                '&:hover .MuiOutlinedInput-notchedOutline': { borderColor: '#cbd5e1' },
                                '&.Mui-focused .MuiOutlinedInput-notchedOutline': { borderColor: '#3858e9', borderWidth: '1px' },
                            }}
                            displayEmpty
                        >
                            <MenuItem value="" sx={{ fontWeight: 600 }}>Standard WordPress Fields</MenuItem>
                            <MenuItem value="acf" sx={{ fontWeight: 600 }}>Advanced Custom Fields (ACF)</MenuItem>
                        </Select>
                    </FormControl>
                </Box>

                <Divider sx={{ my: 4, borderColor: '#eaedf2' }} />

                {/* 2. Sync Destination */}
                <Box sx={{ mb: 5 }}>
                    <Typography variant="overline" sx={{ fontWeight: 600, color: '#3858e9', fontSize: '13px', letterSpacing: '1px', display: 'block', mb: 1.5, textTransform: 'uppercase' }}>
                        2. Synchronization Target
                    </Typography>
                    <Typography variant="body2" sx={{ mb: 2.5, color: '#50575e', fontWeight: 500, fontSize: '13px' }}>Select whether to sync data to your CRM or Helpdesk service.</Typography>
                    
                    <ToggleButtonGroup
                        value={formData.syncOption}
                        exclusive
                        onChange={(e, newValue) => {
                            if (newValue !== null) {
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

                {/* 3. Provider & Module */}
                <Box sx={{ mb: 5 }}>
                    <Typography variant="overline" sx={{ fontWeight: 600, color: '#3858e9', fontSize: '13px', letterSpacing: '1px', display: 'block', mb: 1.5, textTransform: 'uppercase' }}>
                        3. Integration & Module Mapping
                    </Typography>
                    <Typography variant="body2" sx={{ mb: 2.5, color: '#50575e', fontWeight: 500, fontSize: '13px' }}>Select your active provider connection and the destination object.</Typography>
                    <Box sx={{ display: 'flex', gap: 3, flexWrap: 'wrap' }}>
                        <Box sx={{ flex: 1, minWidth: '300px' }}>
                            <Typography variant="caption" sx={{ mb: 1, fontWeight: 600, display: 'block', color: '#1d2327', ml: 0.5, fontSize: '13px' }}>
                                Select Active Provider
                            </Typography>
                            <FormControl fullWidth>
                                <Select
                                    name="selectedCrm"
                                    value={formData.selectedCrm || ""}
                                    onChange={handleChange}
                                    sx={{ 
                                        height: '40px', 
                                        borderRadius: '8px',
                                        backgroundColor: '#ffffff',
                                        fontSize: '13px',
                                        '& .MuiOutlinedInput-notchedOutline': { borderColor: '#eaedf2' },
                                        '&:hover .MuiOutlinedInput-notchedOutline': { borderColor: '#cbd5e1' },
                                        '&.Mui-focused .MuiOutlinedInput-notchedOutline': { borderColor: '#3858e9', borderWidth: '1px' },
                                    }}
                                    displayEmpty
                                    disabled={loadingModules}
                                >
                                    <MenuItem value="" disabled>Choose a connection...</MenuItem>
                                    {crmList.map((crm) => (
                                        <MenuItem key={`crm-${crm.id}`} value={crm.id} sx={{ fontWeight: 600 }}>{crm.name} ({crm.provider_name})</MenuItem>
                                    ))}
                                    {crmList.length === 0 && <MenuItem value="" disabled>No connections available</MenuItem>}
                                </Select>
                            </FormControl>
                        </Box>

                        <Box sx={{ flex: 1, minWidth: '300px' }}>
                            <Typography variant="caption" sx={{ mb: 1, fontWeight: 600, display: 'block', color: '#1d2327', ml: 0.5, fontSize: '13px' }}>
                                Destination Module
                            </Typography>
                            <FormControl fullWidth>
                                <Select
                                    name="syncUserAs"
                                    value={formData.syncUserAs}
                                    onChange={handleChange}
                                    sx={{ 
                                        height: '40px', 
                                        borderRadius: '8px',
                                        backgroundColor: '#ffffff',
                                        fontSize: '13px',
                                        '& .MuiOutlinedInput-notchedOutline': { borderColor: '#eaedf2' },
                                        '&:hover .MuiOutlinedInput-notchedOutline': { borderColor: '#cbd5e1' },
                                        '&.Mui-focused .MuiOutlinedInput-notchedOutline': { borderColor: '#3858e9', borderWidth: '1px' },
                                    }}
                                    displayEmpty
                                    disabled={loadingModules || !formData.selectedCrm}
                                >
                                    {loadingModules ? (
                                        <MenuItem disabled>Retrieving modules...</MenuItem>
                                    ) : modules && modules.length > 0 ? (
                                        modules.map((m: any) => (
                                            <MenuItem key={m.api_name} value={m.api_name} sx={{ fontWeight: 600 }}>{m.label}</MenuItem>
                                        ))
                                    ) : (
                                        formData.syncOption === 'Helpdesk_DataBucket' ? (
                                            <MenuItem value="Tickets" sx={{ fontWeight: 600 }}>Tickets</MenuItem>
                                        ) : (
                                            [
                                                <MenuItem key="leads" value="Leads" sx={{ fontWeight: 600 }}>Leads</MenuItem>,
                                                <MenuItem key="contacts" value="Contacts" sx={{ fontWeight: 600 }}>Contacts</MenuItem>
                                            ]
                                        )
                                    )}
                                </Select>
                            </FormControl>
                        </Box>
                    </Box>
                </Box>

                <Divider sx={{ my: 4, borderColor: '#eaedf2' }} />

                {/* 4. Advanced Settings */}
                <Box sx={{ mb: 6 }}>
                    <Typography variant="overline" sx={{ fontWeight: 600, color: '#3858e9', fontSize: '13px', letterSpacing: '1px', display: 'block', mb: 1.5, textTransform: 'uppercase' }}>
                        4. Collision & Attribution
                    </Typography>
                    <Box sx={{ display: 'flex', gap: 3, flexWrap: 'wrap' }}>
                        <Box sx={{ flex: 1, minWidth: '300px' }}>
                            <Typography variant="caption" sx={{ mb: 1, fontWeight: 600, display: 'block', color: '#1d2327', ml: 0.5, fontSize: '13px' }}>
                                Duplicate Handling
                            </Typography>
                            <FormControl fullWidth>
                                <Select
                                    name="duplicateOption"
                                    value={formData.duplicateOption}
                                    onChange={handleChange}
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
                                    <MenuItem value="update" sx={{ fontWeight: 600 }}>Update Existing Record</MenuItem>
                                    <MenuItem value="skip" sx={{ fontWeight: 600 }}>Skip Sync for Match</MenuItem>
                                </Select>
                            </FormControl>
                        </Box>

                        <Box sx={{ flex: 1, minWidth: '300px' }}>
                            <Typography variant="caption" sx={{ mb: 1, fontWeight: 600, display: 'block', color: '#1d2327', ml: 0.5, fontSize: '13px' }}>
                                Ownership Attribution
                            </Typography>
                            <FormControl fullWidth>
                                <Select
                                    name="leadOwner"
                                    value={formData.leadOwner}
                                    onChange={handleChange}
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
                                    <MenuItem value="User" sx={{ fontWeight: 600 }}>WordPress Account User</MenuItem>
                                </Select>
                            </FormControl>
                        </Box>
                    </Box>
                </Box>

                {/* Footer Controls */}
                <Box sx={{ 
                    display: 'flex', 
                    flexWrap: 'wrap',
                    justifyContent: 'space-between', 
                    alignItems: 'center', 
                    gap: 3,
                    p: { xs: 2, sm: 3 }, 
                    backgroundColor: '#f8fafc', 
                    borderRadius: '12px', 
                    border: '1px solid #eaedf2',
                    mt: 4 
                }}>
                    <Box sx={{ display: 'flex', alignItems: 'center', gap: 2 }}>
                        <Typography variant="body2" sx={{ fontWeight: 600, color: '#50575e', fontSize: '13px' }}>Sync Mode:</Typography>
                        <Box sx={{ display: 'flex', alignItems: 'center', backgroundColor: '#ffffff', px: 2, height: '40px', borderRadius: '8px', border: '1px solid #eaedf2' }}>
                            <Typography variant="caption" sx={{ color: autoSync ? '#9ca3af' : '#10b981', fontWeight: 600, fontSize: '11px' }}>MANUAL</Typography>
                            <Switch 
                                size="small"
                                checked={autoSync}
                                onChange={handleToggleAutoSync}
                                sx={{ 
                                    mx: 1,
                                    '& .MuiSwitch-switchBase.Mui-checked': { color: '#3858e9' },
                                    '& .MuiSwitch-switchBase.Mui-checked + .MuiSwitch-track': { backgroundColor: '#3858e9' }
                                }}
                            />
                            <Typography variant="caption" sx={{ color: autoSync ? '#10b981' : '#9ca3af', fontWeight: 600, fontSize: '11px' }}>AUTO</Typography>
                        </Box>
                    </Box>
                    
                    <Box sx={{ display: 'flex', gap: 2, alignItems: 'center', flexWrap: 'wrap' }}>
                        {syncing && (
                            <Box sx={{ display: 'flex', alignItems: 'center', gap: 1.5, mr: 1 }}>
                                <CircularProgress size={18} thickness={6} sx={{ color: '#3858e9' }} />
                                <Typography variant="caption" sx={{ fontWeight: 600, color: '#3858e9', fontSize: '11px' }}>Batch: {syncProgress.current} processed</Typography>
                            </Box>
                        )}
                        <Button 
                            variant="outlined" 
                            disabled={!formData.selectedCrm || loadingModules || syncing} 
                            onClick={handleManualSync}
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
                            {syncing ? 'Processing...' : 'Run Manual Sync ↻'}
                        </Button>
                        <Button 
                            variant="contained" 
                            disabled={!formData.selectedCrm || loadingModules || syncing} 
                            onClick={() => setShowMapping(true)}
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
                            Configure Mapping →
                        </Button>
                    </Box>
                </Box>
            </Card>

            <Snackbar 
                open={snackOpen} 
                autoHideDuration={4000} 
                onClose={() => setSnackOpen(false)} 
                anchorOrigin={{ vertical: "top", horizontal: "right" }}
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