import { useState, useEffect } from "react";
import { Grid, Typography, Box, Chip, Stack, Paper, Button, Snackbar, Alert } from "@mui/material";
import axios from "axios";

declare const smack_ccp_data: { ajax_url: string; nonce: string; } | undefined;

interface UserMappingSectionProps {
    onBack: () => void;
    selectedCrm: string;
    syncUserAs: string;
}

export default function UserMappingSection({ onBack, selectedCrm, syncUserAs }: UserMappingSectionProps) {
    const [snackOpen, setSnackOpen] = useState(false);
    const [snackMessage, setSnackMessage] = useState("");
    const [snackSeverity, setSnackSeverity] = useState<"success" | "error">("success");

    const [wpFields, setWpFields] = useState<{ label: string; name: string }[]>([]);

    const [fields, setFields] = useState<{ crmField: string; crmFieldName: string; wpField: string }[]>([]);
    const [loadingFields, setLoadingFields] = useState(false);

    useEffect(() => {
        const loadContent = async () => {
            setLoadingFields(true);

            // 1. Fetch WP Fields first
            let currentWpFields: { label: string; name: string }[] = [];
            try {
                const wpFormData = new FormData();
                wpFormData.append("action", "smack_ccp_get_wp_user_fields");
                wpFormData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");
                const wpResponse = await axios.post(smack_ccp_data?.ajax_url || "", wpFormData);
                if (wpResponse.data?.success && Array.isArray(wpResponse.data.data?.fields)) {
                    currentWpFields = wpResponse.data.data.fields;
                    setWpFields(currentWpFields);
                }
            } catch (error) {
                console.error("Error fetching WP fields:", error);
            }

            // 2. Fetch Provider Fields
            const formData = new FormData();
            formData.append("action", "smack_ccp_retrieve_provider_fields");
            formData.append("credentials_id", selectedCrm);
            formData.append("module_type", syncUserAs);
            formData.append("securekey", smack_ccp_data?.nonce || "");

            try {
                console.log("CCP: Fetching provider fields for:", selectedCrm, syncUserAs);
                const provResp = await axios.post(smack_ccp_data?.ajax_url || "", formData);
                console.log("CCP: Provider fields response:", provResp.data);

                let realProvFields: any[] = [];
                if (provResp.data?.success && Array.isArray(provResp.data.data?.provider_fields)) {
                    realProvFields = provResp.data.data.provider_fields;
                } else if (!provResp.data?.success) {
                    setSnackMessage(provResp.data?.data?.message || "Failed to fetch fields from " + syncUserAs);
                    setSnackSeverity("error");
                    setSnackOpen(true);
                }

                if (realProvFields.length === 0) {
                    console.warn("CCP: No fields returned for", syncUserAs);
                }

                // 3. Fetch Existing Mapping
                const mapFormData = new FormData();
                mapFormData.append("action", "smack_ccp_get_usersync_mapping");
                mapFormData.append("credentials_id", selectedCrm);
                mapFormData.append("securekey", smack_ccp_data?.nonce || "");

                const mapResp = await axios.post(smack_ccp_data?.ajax_url || "", mapFormData);

                // Define common auto-mapping rules
                const autoMapRules: { [key: string]: string[] } = {
                    "Username": ["user_login", "Username", "Subject", "Ticket Subject", "Ticket", "Account Name", "Company"],
                    "First Name": ["First Name", "Firstname", "Given Name", "first_name", "First_Name", "FirstName"],
                    "Last Name": ["Last Name", "Surname", "Lastname", "Family Name", "last_name", "Last_Name", "LastName"],
                    "Email Address": ["Email Address", "Email", "User Email", "Requester", "Requester Email", "user_email", "mail", "Work Email"],
                    "Biography": ["Description", "Summary", "Message", "Comment", "Body", "description", "About"],
                    "Phone": ["Phone", "Mobile Number", "Contact Number", "Mobile", "Billing Phone", "phone_number", "Mobile Phone", "Home Phone"],
                    "Website": ["Website", "URL", "Web", "user_url", "Site"]
                };

                const getAutoMappedWpField = (crmLabel: string, wpFieldsList: { label: string; name: string }[]) => {
                    if (!crmLabel) return "";
                    const lowerCrmLabel = crmLabel.toLowerCase().trim();

                    // 1. Pure Exact Match - Highest Priority
                    for (const [wpLabel, patterns] of Object.entries(autoMapRules)) {
                        if (patterns.some(p => p.toLowerCase() === lowerCrmLabel)) {
                            const found = wpFieldsList.find(wf => wf.label.toLowerCase() === wpLabel.toLowerCase());
                            if (found) return found.name;
                        }
                    }

                    // 2. Partial Match - Lower Priority
                    for (const [wpLabel, patterns] of Object.entries(autoMapRules)) {
                        if (patterns.some(p => {
                            const lp = p.toLowerCase();
                            return (lowerCrmLabel.length > 3 && lp.length > 3 && (lowerCrmLabel.includes(lp) || lp.includes(lowerCrmLabel)));
                        })) {
                            const found = wpFieldsList.find(wf => wf.label.toLowerCase() === wpLabel.toLowerCase());
                            if (found) return found.name;
                        }
                    }
                    return "";
                };

                if (mapResp.data?.success && Array.isArray(mapResp.data.data?.mapping) && mapResp.data.data.mapping.length > 0) {
                    const refreshedMapping = mapResp.data.data.mapping.map((m: any) => {
                        const pf = realProvFields.find(f => f.name === m.crmFieldName || f.label === m.crmField);
                        return {
                            ...m,
                            crmField: pf ? pf.label : (m.crmField || m.crmFieldName)
                        };
                    });

                    const mappedNames = refreshedMapping.map((m: any) => m.crmFieldName);
                    const newFields = realProvFields
                        .filter(f => !mappedNames.includes(f.name))
                        .map(f => ({
                            crmField: f.label,
                            crmFieldName: f.name,
                            wpField: getAutoMappedWpField(f.label, currentWpFields)
                        }));

                    setFields([...refreshedMapping, ...newFields]);
                } else {
                    const initialMap = realProvFields.map((cf: any) => ({
                        crmField: cf.label,
                        crmFieldName: cf.name,
                        wpField: getAutoMappedWpField(cf.label, currentWpFields),
                    }));
                    setFields(initialMap);
                }
            } catch (error) {
                console.error("Error loading mapping content:", error);
            }
            setLoadingFields(false);
        };

        loadContent();
    }, [selectedCrm, syncUserAs]);

    const handleAutoMap = () => {
        // Define common auto-mapping rules inside for access
        const autoMapRules: { [key: string]: string[] } = {
            "Username": ["user_login", "Username", "Subject", "Ticket Subject", "Ticket"],
            "First Name": ["First Name", "Firstname", "Given Name", "First_Name", "FirstName"],
            "Last Name": ["Last Name", "Surname", "Lastname", "Family Name", "Last_Name", "LastName"],
            "Email Address": ["Email Address", "Email", "User Email", "Requester", "Requester Email", "user_email", "mail", "Work Email"],
            "Biography": ["Description", "Summary", "Message", "Comment", "Body", "description", "About"],
            "Phone": ["Phone", "Mobile Number", "Contact Number", "Mobile", "Billing Phone", "phone_number", "Mobile Phone", "Home Phone"],
            "Website": ["Website", "URL", "Web", "user_url", "Site"]
        };

        const getAutoMappedWpFieldInternal = (crmLabel: string) => {
            if (!crmLabel) return "";
            const lowerCrmLabel = crmLabel.toLowerCase().trim();
            for (const [wpLabel, patterns] of Object.entries(autoMapRules)) {
                if (patterns.some(p => p.toLowerCase() === lowerCrmLabel)) {
                    const found = wpFields.find(wf => wf.label.toLowerCase() === wpLabel.toLowerCase());
                    if (found) return found.name;
                }
            }
            for (const [wpLabel, patterns] of Object.entries(autoMapRules)) {
                if (patterns.some(p => {
                    const lp = p.toLowerCase();
                    return (lowerCrmLabel.length > 3 && lp.length > 3 && (lowerCrmLabel.includes(lp) || lp.includes(lowerCrmLabel)));
                })) {
                    const found = wpFields.find(wf => wf.label.toLowerCase() === wpLabel.toLowerCase());
                    if (found) return found.name;
                }
            }
            return "";
        };

        const updated = fields.map(f => ({
            ...f,
            wpField: getAutoMappedWpFieldInternal(f.crmField)
        }));
        setFields(updated);

        setSnackSeverity("success");
        setSnackMessage("Auto-mapping applied! Check the fields and save.");
        setSnackOpen(true);
    };

    const handleDrop = (e: React.DragEvent<HTMLDivElement>, index: number) => {
        e.preventDefault();
        const value = e.dataTransfer.getData("text/plain");
        const updated = [...fields];
        updated[index].wpField = value;
        setFields(updated);
    };

    const handleDragStart = (e: React.DragEvent, label: string) => {
        e.dataTransfer.setData("text/plain", label);
    };

    const handleSave = async () => {
        const formData = new FormData();
        formData.append("action", "smack_ccp_handle_usersync_mapping_save");
        formData.append("credentials_id", selectedCrm);
        formData.append("sync_user_as", syncUserAs);
        formData.append("mapping", JSON.stringify(fields));
        formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");

        try {
            const response = await axios.post(smack_ccp_data?.ajax_url || "", formData);
            if (response.data?.success) {
                setSnackSeverity("success");
                setSnackMessage(response.data.data?.message || "User Mapping saved successfully!");
                setSnackOpen(true);
                setTimeout(() => {
                    onBack();
                }, 3000);
            } else {
                setSnackSeverity("error");
                setSnackMessage(response.data.data?.message || "Failed to save mapping.");
                setSnackOpen(true);
            }
        } catch (error) {
            console.error("Error saving mapping:", error);
            setSnackSeverity("error");
            setSnackMessage("Failed to save mapping.");
            setSnackOpen(true);
        }
    };

    return (
        <Box sx={{ padding: "10px" }}>
            <Box sx={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', mb: 4 }}>
                <Box>
                    <Typography variant="overline" sx={{ fontWeight: 600, color: '#3858e9', fontSize: '13px', lineHeight: 1.4, letterSpacing: '1px', display: 'block', mb: 1.5, textTransform: 'uppercase' }}>
                        Data Relationship Mapping
                    </Typography>
                    <Typography variant="h5" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '16px', lineHeight: 1.4 , display: 'flex', alignItems: 'center', gap: 1.5 }}>
                        <span style={{ fontSize: '20px' }}>🔗</span> User Mapping: {syncUserAs}
                    </Typography>
                </Box>
                <Button
                    variant="outlined"
                    onClick={onBack}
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
                    ← Back to Sync Settings
                </Button>
            </Box>

            <Paper elevation={0} sx={{ borderRadius: "12px", p: 4, backgroundColor: "#ffffff", border: "1px solid #eaedf2", boxShadow: "none" }}>
                {/* Header for Mapping Table */}
                <Box sx={{
                    display: "flex",
                    px: 3,
                    py: 2,
                    mb: 3,
                    backgroundColor: "#f8fafc",
                    borderRadius: "8px",
                    border: "1px solid #eaedf2"
                }}>
                    <Box sx={{ width: "40%" }}>
                        <Typography variant="caption" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '13px', textTransform: 'none', letterSpacing: '0.5px' }}>Destination Field ({syncUserAs})</Typography>
                    </Box>
                    <Box sx={{ width: "60%" }}>
                        <Typography variant="caption" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '13px', textTransform: 'none', letterSpacing: '0.5px' }}>WP User Data Field</Typography>
                    </Box>
                </Box>

                <Box sx={{ display: "flex", gap: 4, alignItems: "flex-start" }}>
                    {/* Mapping List */}
                    <Box sx={{ width: "65%" }}>
                        {loadingFields ? (
                            <Box sx={{ p: 4, textAlign: 'center' }}>
                                <Typography variant="body2" sx={{ color: '#50575e', fontWeight: 500, fontSize: '13px' }}>Synchronizing field structures...</Typography>
                            </Box>
                        ) : fields.map((item, index) => (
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
                                    <Typography sx={{ fontWeight: 600, color: '#1d2327', fontSize: '13px' }}>{item.crmField}</Typography>
                                    <Typography variant="caption" sx={{ color: '#9ca3af', fontSize: '11px' }}>API: {item.crmFieldName}</Typography>
                                </Box>
                                <Box
                                    sx={{
                                        width: "60%",
                                        display: "flex",
                                        alignItems: "center",
                                        border: item.wpField ? "1.5px solid #cbd5e1" : "1.5px dashed #eaedf2",
                                        borderRadius: '8px',
                                        px: 2,
                                        backgroundColor: item.wpField ? "#f8fafc" : "#ffffff",
                                        minHeight: "40px",
                                        transition: 'all 0.2s ease',
                                        '&:hover': { borderColor: '#3858e9', backgroundColor: '#f8fafc' }
                                    }}
                                    onDragOver={(e) => {
                                        e.preventDefault();
                                        (e.currentTarget as HTMLElement).style.borderColor = '#3858e9';
                                        (e.currentTarget as HTMLElement).style.backgroundColor = '#f8fafc';
                                    }}
                                    onDragLeave={(e) => {
                                        (e.currentTarget as HTMLElement).style.borderColor = item.wpField ? "#cbd5e1" : "#eaedf2";
                                        (e.currentTarget as HTMLElement).style.backgroundColor = item.wpField ? "#f8fafc" : "#ffffff";
                                    }}
                                    onDrop={(e) => {
                                        (e.currentTarget as HTMLElement).style.borderColor = "#cbd5e1";
                                        (e.currentTarget as HTMLElement).style.backgroundColor = "#f8fafc";
                                        handleDrop(e, index);
                                    }}
                                >
                                    {item.wpField ? (
                                        <>
                                            <Chip
                                                label={item.wpField}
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
                                                    updated[index].wpField = "";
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
                                                    '&:hover': { backgroundColor: '#fef2f2' }
                                                }}
                                            >
                                                <span style={{ fontSize: '18px' }}>×</span>
                                            </Box>
                                        </>
                                    ) : (
                                        <Typography sx={{ color: "#9ca3af", fontSize: '13px', fontWeight: 500 }}>Drop field here...</Typography>
                                    )}
                                </Box>
                            </Box>
                        ))}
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
                            boxShadow: 'none'
                        }}>
                            <Typography sx={{ fontWeight: 600, mb: 2, color: "#1d2327", fontSize: '13px', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                                Available WP Fields
                            </Typography>
                            <Stack direction="row" spacing={1} useFlexGap flexWrap="wrap">
                                {wpFields.map((wp, i) => (
                                    <Chip
                                        key={i}
                                        label={wp.label}
                                        variant="filled"
                                        draggable
                                        onDragStart={(e) => handleDragStart(e, wp.name)}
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
                                    💡 Quick Tip
                                </Typography>
                                <Typography variant="caption" sx={{ color: '#50575e', lineHeight: 1.4, fontSize: '13px', fontWeight: 500 }}>
                                    Drag and drop WP fields to the destination fields to create a mapping.
                                </Typography>
                            </Box>
                        </Box>
                    </Box>
                </Box>

                {/* Footer Actions */}
                <Box sx={{
                    display: "flex",
                    justifyContent: "space-between",
                    alignItems: 'center',
                    px: 2,
                    py: 3,
                    mt: 4,
                    borderTop: "1px solid #eaedf2"
                }}>
                    <Typography variant="body2" sx={{ color: '#50575e', fontWeight: 600, fontSize: '13px' }}>
                        {fields.filter(f => f.wpField).length} of {fields.length} fields mapped
                    </Typography>

                    <Stack direction="row" spacing={2}>
                        <Button
                            variant="outlined"
                            onClick={handleAutoMap}
                            sx={{
                                textTransform: 'none',
                                fontWeight: 600,
                                fontSize: '13px',
                                color: '#3858e9',
                                borderColor: '#3858e9',
                                borderRadius: '8px',
                                height: '40px',
                                px: 3,
                                '&:hover': { borderColor: '#2945ba', backgroundColor: 'rgba(79, 70, 229, 0.05)' }
                            }}
                        >
                            ✨ Magic Auto-Map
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
                            Save Mapping
                        </Button>
                    </Stack>
                </Box>
            </Paper>

            <Snackbar open={snackOpen} autoHideDuration={4000} onClose={() => setSnackOpen(false)} anchorOrigin={{ vertical: "top", horizontal: "right" }}>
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
