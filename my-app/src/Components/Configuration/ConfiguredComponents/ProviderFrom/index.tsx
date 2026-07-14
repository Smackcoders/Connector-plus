// Import Section
import { useDispatch, useSelector } from "react-redux";
import { showNotification } from "../../../../Store/Slice/notificationSlice";
import {
    Box,
    TextField,
    Typography,
    MenuItem,
    Select,
    FormControl,
    InputLabel,
    SelectChangeEvent,
    Button,
} from "@mui/material";
import { useState, useMemo, useEffect } from "react";
import axios from "axios";

// Interfaces
type Field = {
    name: string;
    type: "text" | "password" | "select";
    label: string;
    options?: { label: string; value: string }[];
};
declare const smack_ccp_data: { 
    ajax_url: string; 
    nonce: string; 
    admin_page_url: string; 
    imagePath: string; 
    redirect_url: string;
} | undefined;

// Functions
export default function ProviderForm() {
    const dispatch = useDispatch();

    const { selectedProvider } = useSelector((state: any) => state.config);
    console.log('selectedProvider', 'color: #0088cc', selectedProvider);
    const [formDatas, setFormDatas] = useState<{ [key: string]: string }>({});
    const [configName, setConfigName] = useState<string>("");
    const editConfig = useSelector((state: any) => state.config.editConfig);



    const fields: Field[] = useMemo(() => {
        try {
            return JSON.parse(selectedProvider?.fields || "[]");
        } catch (e) {
            console.error("Invalid field JSON", e);
            return [];
        }
    }, [selectedProvider])


    const handleTextChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const { name, value } = e.target;
        setFormDatas((prev) => ({ ...prev, [name]: value }));
    };


    const handleSave = async () => {
        const providerName = selectedProvider?.provider_name || "";

        if (!configName.trim()) {
            dispatch(showNotification({ message: "Please enter a Configuration Name.", severity: "warning" }));
            return;
        }

        if (!providerName) {
            dispatch(showNotification({ 
                message: "Provider information is missing. Please restart the configuration.", 
                severity: "error" 
            }));
            return;
        }

        const formData = new FormData();
        formData.append("action", "smack_ccp_save_credentials");
        formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");
        formData.append("provider", providerName);
        formData.append("credential_name", configName);
        formData.append("credentials", JSON.stringify(formDatas));
        if (editConfig?.id) {
            formData.append("id", editConfig.id);
        }

        try {
            if (!smack_ccp_data?.ajax_url) {
                dispatch(showNotification({ 
                    message: "Connection error: AJAX URL is missing. Please refresh the page.", 
                    severity: "error" 
                }));
                console.error("AJAX URL is undefined.");
                return;
            }

            const response = await axios.post(
                smack_ccp_data.ajax_url,
                formData,
                { headers: { "Content-Type": "multipart/form-data" } }
            );

            if (response.data.success) {
                const authUrl = response.data?.data?.auth_url;
                if (authUrl) {
                    window.location.href = authUrl;
                    return;
                }
                dispatch(showNotification({ message: "Credentials saved successfully!", severity: "success" }));
                setTimeout(() => window.location.reload(), 1500);
            } else {
                dispatch(showNotification({ 
                    message: "Failed to save: " + (response.data.data?.message || response.data.message || "Unknown error"), 
                    severity: "error" 
                }));
                console.error("❌ Response unsuccessful:", response.data);
            }
        } catch (error: any) {
            dispatch(showNotification({ message: "Network error: Could not connect to the server.", severity: "error" }));
            console.error("❌ Error during AJAX call:", error);
        }
    };



    const handleConfigNameChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const { value } = e.target;
        setConfigName(value);

    };

    const isFormValid = fields.every(field => formDatas[field.name]?.trim());


    useEffect(() => {
        if (editConfig) {
            const cleanName = editConfig.name?.replace(/\\"/g, '"').replace(/^"|"$/g, "") || "";
            setConfigName(cleanName);
            const initialData: { [key: string]: string } = {};

            fields.forEach((field) => {
                if (editConfig.hasOwnProperty(field.name)) {
                    initialData[field.name] = editConfig[field.name];
                }
            });

            setFormDatas(initialData);
        } else {
            // Auto-fill redirect/callback URLs for new credentials
            const autoFillData: { [key: string]: string } = {};
            fields.forEach((field) => {
                const fieldName = field.name.toLowerCase();
                if ((fieldName.includes('redirect') || fieldName.includes('callback')) && smack_ccp_data?.redirect_url) {
                    autoFillData[field.name] = smack_ccp_data.redirect_url;
                }
            });
            if (Object.keys(autoFillData).length > 0) {
                setFormDatas((prev) => ({ ...prev, ...autoFillData }));
            }
        }
    }, [editConfig, fields]);

    return (
        <Box>
            <Box display="flex" alignItems="center" gap={2}>
                <img
                    src={`${smack_ccp_data?.imagePath}/${selectedProvider?.provider_name === 'vtiger' ? 'Vtiger.png' :
                        selectedProvider?.provider_name === 'suite' ? 'Suitecrm.png' :
                            selectedProvider?.provider_name === 'zoho' ? 'Zoho_CRM.png' :
                                selectedProvider?.provider_name === 'zoho-plus' ? 'Zoho_CRM_Plus.png' :
                                    selectedProvider?.provider_name === 'salesforce' ? 'Salesforce.png' :
                                        selectedProvider?.provider_name === 'joforcecrm' ? 'joforce.png' :
                                            selectedProvider?.provider_name === 'freshsales' ? 'Freshsales.png' :
                                                selectedProvider?.provider_name === 'zoho_support' ? 'Zoho_Support.png' :
                                                    selectedProvider?.provider_name === 'freshdesk' ? 'FreshDesk.png' :
                                                        selectedProvider?.provider_name === 'zendesk' ? 'Zendesk.png' :
                                            'Vtiger.png'
                        }`}
                    alt={selectedProvider?.provider_name}
                    style={{ width: 50, height: 50 }}
                />

                <TextField
                    fullWidth
                    value={configName}
                    onChange={handleConfigNameChange}
                    placeholder="Enter the configuration name"
                    autoComplete="off"
                    sx={{ mt: 1 }}
                />
            </Box>

            <Box display="flex" flexWrap="wrap" gap={2} mt={2}>
                {fields.map((field, index) => {
                    const isLastTwoFields =
                        fields.length >= 4 && (index === fields.length - 2 || index === fields.length - 1);

                    return (
                        <Box
                            key={field.name}
                            sx={{
                                width: isLastTwoFields ? "48%" : "100%",
                                display: "flex",
                                flexDirection: "column",
                            }}
                        >
                            <Typography fontWeight="bold">{field.label}:</Typography>

                            {field.type === "select" ? (
                                <select
                                    name={field.name}
                                    value={formDatas[field.name] || ""}
                                    onChange={(e) =>
                                        setFormDatas((prev) => ({ ...prev, [e.target.name]: e.target.value }))
                                    }
                                    style={{
                                        width: '100%',
                                        height: '35px',
                                        padding: '0 10px',
                                        border: '1px solid rgba(0, 0, 0, 0.23)',
                                        borderRadius: '4px',
                                        fontSize: '16px',
                                        marginTop: '8px',
                                        color: formDatas[field.name] ? '#000' : '#888',
                                    }}
                                >
                                    <option value="" disabled>
                                        {field.label}
                                    </option>
                                    {field.options?.map((option) => (
                                        <option key={option.value} value={option.value}>
                                            {option.label}
                                        </option>
                                    ))}
                                </select>

                            ) : (
                                <TextField
                                    fullWidth
                                    type={field.type}
                                    name={field.name}
                                    value={formDatas[field.name] || ""}
                                    onChange={handleTextChange}
                                    autoComplete="off"
                                    sx={{ mt: 1 }}
                                />
                            )}
                        </Box>
                    );
                })}
            </Box>

            <Box mt={3} display="flex" justifyContent="flex-end">
                <Button
                    variant="contained"
                    onClick={handleSave}
                >
                    Save
                </Button>
            </Box>
        </Box>
    );
}
