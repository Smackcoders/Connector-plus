import { Box, TextField, Typography } from "@mui/material";
// import EditIcon from '@mui/icons-material/Edit';
// import CheckIcon from '@mui/icons-material/Check';
import { useState, useEffect, useRef } from 'react';
import { useSelector } from "react-redux";
import axios from "axios";
import { useDispatch } from "react-redux";
import { setZoho } from "../../../../Store/Slice/configurationSlice";
const data = {
    name: "",
    api_endpoint_url: "",
    username: "",
    password: "",
    domain: '',
    credential_type: "zohocrm"
};

declare const smack_ccp_data: { ajax_url: string; nonce: string; admin_page_url: string; imagePath: string } | undefined;

export default function Zohocrm() {
    const dispatch = useDispatch();
    const { editConfig } = useSelector((state: any) => state.config);
    const { listData = [] } = useSelector((state: any) => state.config) || {};
    // const [isEditable, setIsEditable] = useState(false);
    const [zohoData, setZohoData] = useState(() => editConfig || data);
    const [error, setError] = useState<string | null>(null);
    const [showmessage, setShowmessage] = useState<String | null>(null)
    const inputRef = useRef<HTMLInputElement>(null);
    const [isLoading, setIsLoading] = useState(false)

    // Handle edit/save toggle
    // const handleEditClick = () => {
    //     if (isEditable) {

    //         if (zohoData.name.trim() === "") {
    //             setError("Name cannot be empty");
    //             return;
    //         }

    //         // Check for duplicate name in listData
    //         const isDuplicate = listData.some((item: any) => item.name === zohoData.name && item.id !== zohoData.id);
    //         if (isDuplicate) {
    //             setError("Name is already taken. Please choose a different name.");
    //             return;
    //         }

    //         console.log('Changes saved:', zohoData); // Log entire state object
    //         setError(null);
    //     }

    //     setIsEditable(!isEditable);
    // };

    // Handle change for any field in the state object
    const handleChange = (e: any) => {
        const { name, value } = e.target;
        setZohoData((prevState: any) => ({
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
            inputRef.current.style.width = `${Math.max(zohoData.name.length * 8, 50)}px`;
        }
    }, [zohoData.name]);

    // Handle save
    const handleSaveClick = async () => {
        setIsLoading(true)
        if (error) {
            return; // Don't allow save if there's an error
        }

        const credentialsObj = {
            zoho_client_id: zohoData.username,
            zoho_client_secret: zohoData.password,
            zoho_redirect_uri: zohoData.api_endpoint_url,
            zoho_region: zohoData.domain || 'com'
        };

        const formData = new FormData();
        formData.append("action", "smack_ccp_save_credentials");
        formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");
        formData.append("provider", "zoho");
        formData.append("credential_name", zohoData.name);
        formData.append("credentials", JSON.stringify(credentialsObj));

        try {
            const response = await axios({
                url: smack_ccp_data?.ajax_url,
                method: "post",
                data: formData,
                headers: { "Content-Type": "multipart/form-data" },
            });
            console.log('response', 'color: #408059', response);
            if (response.data.success) {
                dispatch(setZoho(zohoData));
                if (response.data.data && response.data.data.auth_url) {
                    window.location.href = response.data.data.auth_url;
                } else {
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
    const handleDomainChange = (e: any) => {
        const selectedDomain = e.target.value;
        setZohoData((prevState: any) => ({
            ...prevState,
            domain: selectedDomain,
        }));
    };
    return (
        <>
            <Box>
                <Box display={"flex"} flexDirection={"row"} alignItems="center">
                    <img
                        src={`${smack_ccp_data?.imagePath}/Zoho CRM.png`}
                        alt="Vtiger Icon"
                        style={{ width: '50px', height: '50px' }}
                    />
                    {/* {isEditable ? (
                        <TextField
                            sx={{ ml: 1, mt: 0.5 }}
                            value={zohoData.name}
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
                        <Typography sx={{ ml: 1 }}>{zohoData.name}</Typography>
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
                    </Typography> */}
                    <TextField
                        placeholder="Enter the Name here"
                        value={zohoData.name}
                        onChange={(e) => handleChange(e)}
                        name="name"
                        error={
                            zohoData.name &&
                            Array.isArray(listData) &&
                            listData.some((item: any) => item.name === zohoData.name && item.id !== zohoData.id)
                        }
                        helperText={
                            zohoData.name &&
                                Array.isArray(listData) &&
                                listData.some((item: any) => item.name === zohoData.name && item.id !== zohoData.id)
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
                    <Typography sx={{ fontWeight: 'bold' }}>Client ID:</Typography>
                    <TextField
                        sx={{ width: "100%", mt: 1 }}
                        value={zohoData.username}
                        name="username" // Field name for CRM URL
                        onChange={handleChange}
                    />
                    <Typography sx={{ fontWeight: 'bold', mt: 1 }}>Client Secret:</Typography>
                    <TextField
                        sx={{ width: "100%", mt: 1 }}
                        value={zohoData.password}
                        name="password" // Field name for username
                        onChange={handleChange}
                    />
                    <Typography sx={{ fontWeight: 'bold', mt: 1 }}>Callback:</Typography>
                    <TextField
                        sx={{ width: "100%", mt: 1 }}
                        value={zohoData.api_endpoint_url}
                        name="api_endpoint_url" // Field name for Access Key
                        onChange={handleChange}
                    />
                    <Typography sx={{ fontWeight: 'bold', mt: 1 }}>Available Domains:</Typography>
                    <select
                        style={{ width: '100%', marginTop: '8px' }}
                        value={zohoData.domain}  // Bind dropdown to zohoData.domain
                        onChange={handleDomainChange}  // Handle domain change
                    >
                        <option value=".com">.com</option>
                        <option value=".in">.in</option>
                        <option value="co">.co</option>
                    </select>
                </Box>

                <Box sx={{ mt: 2, display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                    <Typography sx={{ color: 'red' }}>
                        {showmessage}
                    </Typography>
                    <button
                        style={{
                            backgroundColor:
                                zohoData.name.trim() === "" ||
                                    zohoData.api_endpoint_url.trim() === "" ||
                                    zohoData.username.trim() === "" ||
                                    zohoData.password.trim() === "" ||
                                    (Array.isArray(listData) &&
                                        listData.some((item: any) => item.name === zohoData.name && item.id !== zohoData.id))
                                    ? "#B0B0B0"
                                    : "#30599F",
                            color: "white",
                            padding: "8px 16px",
                            border: "none",
                            borderRadius: "4px",
                            fontSize: "14px",
                            cursor:
                                zohoData.name.trim() === "" ||
                                    zohoData.api_endpoint_url.trim() === "" ||
                                    zohoData.username.trim() === "" ||
                                    zohoData.password.trim() === "" ||
                                    zohoData.domain.trim() === "" ||
                                    (Array.isArray(listData) &&
                                        listData.some((item: any) => item.name === zohoData.name && item.id !== zohoData.id))
                                    ? "not-allowed"
                                    : "pointer",
                        }}
                        onClick={handleSaveClick}
                        disabled={
                            zohoData.name.trim() === "" ||
                            zohoData.api_endpoint_url.trim() === "" ||
                            zohoData.username.trim() === "" ||
                            zohoData.password.trim() === "" ||
                            zohoData.domain.trim() === "" ||
                            (Array.isArray(listData) &&
                                listData.some((item: any) => item.name === zohoData.name && item.id !== zohoData.id))
                        }
                    >
                        {isLoading ? "Saving..." : "Save Configure"}
                    </button>


                </Box>


            </Box>
        </>
    );
}
