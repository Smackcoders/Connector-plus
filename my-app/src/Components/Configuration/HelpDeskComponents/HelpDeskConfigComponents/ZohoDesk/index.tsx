import { Box, TextField, Typography } from "@mui/material";
// import EditIcon from '@mui/icons-material/Edit';
// import CheckIcon from '@mui/icons-material/Check';
import { useState, useEffect, useRef } from 'react';
import { useSelector } from "react-redux";
import axios from "axios";

const data = {
    name: "",
    api_endpoint_url: "",
    username: "",
    password: "",
    Organationid: '',
    domain: '',
    credential_type: "ZohoSupport"
};

declare const smack_ccp_data: { ajax_url: string; nonce: string; admin_page_url: string; imagePath: string } | undefined;

export default function ZohoSupport() {
    const { editConfig } = useSelector((state: any) => state.config);
    const listData = useSelector((state: any) => state.config.listData) || [];
    // const [isEditable, setIsEditable] = useState(false);
    const [deskData, setDeskData] = useState(() => editConfig || data);
    const [error, setError] = useState<string | null>(null);
    const [showmessage, setShowmessage] = useState<String | null>(null)
    const inputRef = useRef<HTMLInputElement>(null);
    const [isLoading, setIsLoading] = useState(false)
    console.log('showmessage', 'color: #99adcc', showmessage);
    // Handle edit/save toggle
    // const handleEditClick = () => {
    //     if (isEditable) {
    //         // Check if the name is empty
    //         if (deskData.name.trim() === "") {
    //             setError("Name cannot be empty");
    //             return;
    //         }

    //         // Check for duplicate name in listData
    //         const isDuplicate = listData.some((item: any) => item.name === deskData.name && item.id !== deskData.id);
    //         if (isDuplicate) {
    //             setError("Name is already taken. Please choose a different name.");
    //             return;
    //         }

    //         console.log('Changes saved:', deskData); // Log entire state object
    //         setError(null);
    //     }

    //     setIsEditable(!isEditable);
    // };

    // Handle change for any field in the state object
    const handleChange = (e: any) => {
        const { name, value } = e.target;
        setDeskData((prevState: any) => ({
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
            inputRef.current.style.width = `${Math.max(deskData.name.length * 8, 50)}px`;
        }
    }, [deskData.name]);

    // Handle save
    const handleSaveClick = async () => {
        setIsLoading(true)
        if (error) {
            return; // Don't allow save if there's an error
        }

        const formData = new FormData();
        formData.append("action", "wpulb_save_help_configuration");
        formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");
        formData.append("name", deskData.name);
        formData.append("api_endpoint_url", deskData.api_endpoint_url);
        formData.append("username", deskData.username);
        formData.append("password", deskData.password);
        formData.append("credential_type", deskData.credential_type);

        try {
            const response = await axios({
                url: smack_ccp_data?.ajax_url,
                method: "post",
                data: formData,
                headers: { "Content-Type": "multipart/form-data" },
            });
            console.log('response', 'color: #408059', response.data.success);
            if (response.data.success) {

                window.location.reload();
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
        setDeskData((prevState: any) => ({
            ...prevState,
            domain: selectedDomain,
        }));
    };
    return (
        <>
            <Box>
                <Box display={"flex"} flexDirection={"row"} alignItems="center">
                    <img
                        src={`${smack_ccp_data?.imagePath}/Vtiger.png`}
                        alt="Vtiger Icon"
                        style={{ width: '50px', height: '50px' }}
                    />
                    {/* {isEditable ? (
                        <TextField
                            sx={{ ml: 1, mt: 0.5 }}
                            value={deskData.name}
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
                        <Typography sx={{ ml: 1 }}>{deskData.name}</Typography>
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
                        value={deskData.name}
                        onChange={(e) => {
                            handleChange(e); // Allow freely changing the input
                        }}
                        name="name"
                        error={
                            deskData.name && listData.some((item: any) => item.name === deskData.name && item.id !== deskData.id)
                        } // Show error if duplicate is found and the field is not empty
                        helperText={
                            deskData.name && listData.some((item: any) => item.name === deskData.name && item.id !== deskData.id)
                                ? "Name already exists!"
                                : ""
                        } // Display helper text if duplicate and field is not empty
                    />
                </Box>

                {error && (
                    <Typography sx={{ color: 'red', mt: 1, fontSize: '12px' }}>
                        {error}
                    </Typography>
                )}

                <Box sx={{ mt: 2 }}>
                    <Typography sx={{ fontWeight: 'bold' }}>Organation id:</Typography>
                    <TextField
                        sx={{ width: "100%", mt: 1 }}
                        value={deskData.Organationid}
                        name="Organationid" // Field name for CRM URL
                        onChange={handleChange}
                    />
                    <Typography sx={{ fontWeight: 'bold', mt: 1 }}>Client id:</Typography>
                    <TextField
                        sx={{ width: "100%", mt: 1 }}
                        value={deskData.username}
                        name="username" // Field name for username
                        onChange={handleChange}
                    />
                    <Typography sx={{ fontWeight: 'bold', mt: 1 }}>Client Secret:</Typography>
                    <TextField
                        sx={{ width: "100%", mt: 1 }}
                        value={deskData.password}
                        name="password" // Field name for Access Key
                        onChange={handleChange}
                    />
                    <Typography sx={{ fontWeight: 'bold', mt: 1 }}>Callback:</Typography>
                    <TextField
                        sx={{ width: "100%", mt: 1 }}
                        value={deskData.api_endpoint_url}
                        name="api_endpoint_url" // Field name for Access Key
                        onChange={handleChange}
                    />
                </Box>
                <Typography sx={{ fontWeight: 'bold', mt: 1 }}>Available Domains:</Typography>
                <select
                    style={{ width: '100%', marginTop: '8px' }}
                    value={deskData.domain}  // Bind dropdown to zohoData.domain
                    onChange={handleDomainChange}  // Handle domain change
                >
                    <option value=".com">.com</option>
                    <option value=".in">.in</option>
                    <option value="co">.co</option>
                </select>
                <Box sx={{ mt: 2, display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                    <Typography sx={{ color: 'red' }}>
                        {showmessage}
                    </Typography>
                    <button
                        style={{
                            backgroundColor: error ? '#B0B0B0' : '#30599F', // Ash color when there's an error
                            color: 'white',
                            padding: '8px 16px',
                            border: 'none',
                            borderRadius: '4px',
                            fontSize: '14px',
                            cursor: error ? 'not-allowed' : 'pointer', // Change cursor if disabled
                            whiteSpace: 'nowrap',
                        }}
                        onClick={handleSaveClick}
                        disabled={!!error || deskData.name === null} // Disable button if there's an error
                    >
                        {isLoading ? "Saving..." : "Save Configure"}
                    </button>
                </Box>


            </Box>
        </>
    );
}
