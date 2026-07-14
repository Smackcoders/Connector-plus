
import { Box, TextField, Typography } from "@mui/material";
// import EditIcon from '@mui/icons-material/Edit';
// import CheckIcon from '@mui/icons-material/Check';
import { useState, useEffect, useRef } from 'react';
import { useSelector } from "react-redux";
import axios from "axios";
import { useDispatch } from "react-redux";
// import { setSalesForce } from "@/Store/Slice/configurationSlice";
import { setSalesForce } from '../../../../Store/Slice/configurationSlice';
const data = {
    name: "",
    api_endpoint_url: "",
    username: "",
    password: "",
    credential_type: "salesforcecrm"
};

declare const smack_ccp_data: { ajax_url: string; nonce: string; admin_page_url: string; imagePath: string; } | undefined;

export default function Salesforce() {
    const dispatch = useDispatch();
    const { editConfig } = useSelector((state: any) => state.config);
    const { listData = [] } = useSelector((state: any) => state.config) || {};
    console.log('%c%s', 'color: #0088cc', listData);
    // const [isEditable, setIsEditable] = useState(false);
    const [salesData, setSalesData] = useState(() => editConfig || data);
    const [error, setError] = useState<string | null>(null);
    const [showmessage, setShowmessage] = useState<String | null>(null)
    const inputRef = useRef<HTMLInputElement>(null);
    const [isLoading, setIsLoading] = useState(false)
    console.log('showmessage', 'color: #99adcc', showmessage);
    // Handle edit/save toggle
    // const handleEditClick = () => {
    //     if (isEditable) {
    //         // Check if the name is empty
    //         if (salesData.name.trim() === "") {
    //             setError("Name cannot be empty");
    //             return;
    //         }

    //         // Check for duplicate name in listData
    //         const isDuplicate = listData.some((item: any) => item.name === salesData.name && item.id !== salesData.id);
    //         if (isDuplicate) {
    //             setError("Name is already taken. Please choose a different name.");
    //             return;
    //         }

    //         console.log('Changes saved:', salesData); // Log entire state object
    //         setError(null);
    //     }

    //     setIsEditable(!isEditable);
    // };

    // Handle change for any field in the state object
    const handleChange = (e: any) => {
        const { name, value } = e.target;
        setSalesData((prevState: any) => ({
            ...prevState,
            [name]: value,
        }));

        if (name === "name") {
            // Clear error when user changes the name
            setError(null);
        }
    };

    // Set input width dynamically based on value length
    useEffect(() => {
        if (inputRef.current) {
            inputRef.current.style.width = `${Math.max(salesData.name.length * 8, 50)}px`;
        }
    }, [salesData.name]);

    // Handle save
    const handleSaveClick = async () => {
        setIsLoading(true)
        if (error) {
            return; // Don't allow save if there's an error
        }

        const credentialsObj = {
            salesforce_consumer_key: salesData.username,
            salesforce_consumer_secret: salesData.password,
            salesforce_callback_url: salesData.api_endpoint_url,
            salesforce_sandbox: salesData.salesforce_sandbox || 'no'
        };

        const formData = new FormData();
        formData.append("action", "smack_ccp_save_credentials"); // Changed to match backend
        formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");
        formData.append("provider", "salesforce");
        formData.append("credential_name", salesData.name);
        formData.append("credentials", JSON.stringify(credentialsObj));

        try {
            const response = await axios({
                url: smack_ccp_data?.ajax_url,
                method: "post",
                data: formData,
                headers: { "Content-Type": "multipart/form-data" },
            });
            console.log('response', 'color: #408059', response.data.success);
            if (response.data.success) {
                dispatch(setSalesForce(salesData));
                if (response.data.data && response.data.data.auth_url) {
                    window.location.href = response.data.data.auth_url;
                } else if (response.data.auth_result === 'oauth_redirect_expected' && response.data.data && response.data.data.auth_url) {
                     window.location.href = response.data.data.auth_url;
                } else {
                    // Fallback if auth_url is directly in response.data (check backend)
                    const authUrl = response.data.auth_url || (response.data.data ? response.data.data.auth_url : null);
                    if (authUrl) {
                        window.location.href = authUrl;
                    }
                }
            }
            if (!response.data.success) {
                setShowmessage(response.data.message)
            }

        } catch (error) {
            console.error("Error during AJAX call:", error);
        } finally {
            setIsLoading(false); // Stop loading when request is finished
        }
    };

    return (
        <>
            <Box>
                {/* <Box display={"flex"} flexDirection={"row"} alignItems="center">
                    <img
                        src={`${smack_ccp_data?.imagePath}/Salesforce.png`}
                        alt="Salesforceicon"
                        style={{ width: '50px', height: '50px' }}
                    />
                    {isEditable ? (
                        <TextField
                            sx={{ ml: 1, mt: 0.5 }}
                            value={salesData.name}
                            onChange={handleChange}
                            disabled={!isEditable}
                            inputRef={inputRef}
                            name="name"  // Name for the field
                            InputProps={{
                                disableUnderline: true,
                                style: {
                                    transition: 'width 0.2s ease',
                                    border: 'none',
                                    color: isEditable ? 'black' : 'darkblack',
                                },
                                inputProps: {
                                    style: {
                                        color: 'darkblack',
                                    }
                                }
                            }}
                            variant="standard"
                        />
                    ) : (
                        <Typography sx={{ ml: 1 }}>{salesData.name}</Typography>
                    )}

                    <Typography sx={{ display: 'flex', alignItems: 'center', ml: 1 }}>
                        {isEditable ? (
                            <CheckIcon
                                sx={{
                                    cursor: error ? 'not-allowed' : 'pointer', // Change cursor when error exists
                                    fontSize: '20px',
                                    color: error ? 'gray' : 'green', // Change color based on error state
                                }}
                                onClick={handleEditClick}
                            />
                        ) : (
                            <EditIcon
                                sx={{ cursor: 'pointer', fontSize: '20px', color: 'gray' }}
                                onClick={handleEditClick}
                            />
                        )}
                    </Typography>
                </Box> */}
                <Box display={"flex"} flexDirection={"row"} alignItems="center">
                    <img
                        src={`${smack_ccp_data?.imagePath}/Salesforce.png`}
                        alt="Salesforceicon"
                        style={{ width: '50px', height: '50px' }}
                    />
                    <TextField
                        placeholder="Enter the Name here"
                        value={salesData.name}
                        onChange={(e) => handleChange(e)}
                        name="name"
                        error={
                            salesData.name &&
                            Array.isArray(listData) &&
                            listData.some((item: any) => item.name === salesData.name && item.id !== salesData.id)
                        }
                        helperText={
                            salesData.name &&
                                Array.isArray(listData) &&
                                listData.some((item: any) => item.name === salesData.name && item.id !== salesData.id)
                                ? "Name already exists!"
                                : ""
                        }
                    />
                </Box>
                {error && (
                    <Typography sx={{ color: 'red', mt: 1, fontSize: '12px' }}>
                        {error}
                    </Typography>
                )}

                <Box sx={{ mt: 2 }}>
                    <Typography sx={{ fontWeight: 'bold' }}>CallBack URL:</Typography>
                    <TextField
                        sx={{ width: "100%", mt: 1 }}
                        value={salesData.api_endpoint_url}
                        name="api_endpoint_url" // Field name for CRM URL
                        onChange={handleChange}
                    />
                    <Typography sx={{ fontWeight: 'bold', mt: 1 }}>Consumer Key:</Typography>
                    <TextField
                        sx={{ width: "100%", mt: 1 }}
                        value={salesData.username}
                        name="username" // Field name for username
                        onChange={handleChange}
                    />
                    <Typography sx={{ fontWeight: 'bold', mt: 1 }}>Consumer Secret:</Typography>
                    <TextField
                        sx={{ width: "100%", mt: 1 }}
                        value={salesData.password}
                        name="password" // Field name for Access Key
                        onChange={handleChange}
                    />
                    <Box sx={{ mt: 2, display: 'flex', alignItems: 'center' }}>
                        <Typography sx={{ fontWeight: 'bold', mr: 2 }}>Sandbox:</Typography>
                        <select
                            name="salesforce_sandbox"
                            value={salesData.salesforce_sandbox || 'no'}
                            onChange={handleChange}
                            style={{ padding: '8px', borderRadius: '4px', border: '1px solid #ccc' }}
                        >
                            <option value="no">No (Production)</option>
                            <option value="yes">Yes (Sandbox)</option>
                        </select>
                    </Box>
                </Box>

                <Box sx={{ mt: 2, display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                    <Typography sx={{ color: 'red' }}>
                        {showmessage}
                    </Typography>
                    <button
                        style={{
                            backgroundColor:
                                salesData.name.trim() === "" ||
                                    salesData.api_endpoint_url.trim() === "" ||
                                    salesData.username.trim() === "" ||
                                    salesData.password.trim() === "" ||
                                    (Array.isArray(listData) &&
                                        listData.some((item: any) => item.name === salesData.name && item.id !== salesData.id))
                                    ? "#B0B0B0"
                                    : "#30599F",
                            color: "white",
                            padding: "8px 16px",
                            border: "none",
                            borderRadius: "4px",
                            fontSize: "14px",
                            cursor:
                                salesData.name.trim() === "" ||
                                    salesData.api_endpoint_url.trim() === "" ||
                                    salesData.username.trim() === "" ||
                                    salesData.password.trim() === "" ||
                                    (Array.isArray(listData) &&
                                        listData.some((item: any) => item.name === salesData.name && item.id !== salesData.id))
                                    ? "not-allowed"
                                    : "pointer",
                        }}
                        onClick={handleSaveClick}
                        disabled={
                            salesData.name.trim() === "" ||
                            salesData.api_endpoint_url.trim() === "" ||
                            salesData.username.trim() === "" ||
                            salesData.password.trim() === "" ||
                            (Array.isArray(listData) &&
                                listData.some((item: any) => item.name === salesData.name && item.id !== salesData.id))
                        }
                    >
                        {isLoading ? "Saving..." : "Save Configure"}
                    </button>

                </Box>


            </Box>
        </>
    );
}
