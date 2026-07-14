import { Box, TextField, Typography } from "@mui/material";
// import EditIcon from '@mui/icons-material/Edit';
// import CheckIcon from '@mui/icons-material/Check';
import { useState, useEffect, useRef } from 'react';
import { useSelector } from "react-redux";
import axios from "axios";

const data = {
    name: "SuiteProPlus",
    api_endpoint_url: "",
    username: "",
    password: "",
    credential_type: "suitecrm"
};

declare const smack_ccp_data: { ajax_url: string; nonce: string; admin_page_url: string } | undefined;

export default function Suite() {
    const { editConfig } = useSelector((state: any) => state.config);
    const listData = useSelector((state: any) => state.config.listData) || [];
    // const [isEditable, setIsEditable] = useState(false);
    const [suiteData, setsuiteData] = useState(() => editConfig || data);
    const [error, setError] = useState<string | null>(null);
    const [showmessage, setShowmessage] = useState<String | null>(null)
    const inputRef = useRef<HTMLInputElement>(null);
    const [isLoading, setIsLoading] = useState(false)
    console.log('showmessage', 'color: #99adcc', showmessage);
    // Handle edit/save toggle
    // const handleEditClick = () => {
    //     if (isEditable) {
    //         // Check if the name is empty
    //         if (suiteData.name.trim() === "") {
    //             setError("Name cannot be empty");
    //             return;
    //         }

    //         // Check for duplicate name in listData
    //         const isDuplicate = listData.some((item: any) => item.name === suiteData.name && item.id !== suiteData.id);
    //         if (isDuplicate) {
    //             setError("Name is already taken. Please choose a different name.");
    //             return;
    //         }

    //         console.log('Changes saved:', suiteData); // Log entire state object
    //         setError(null);
    //     }

    //     setIsEditable(!isEditable);
    // };

    // Handle change for any field in the state object
    const handleChange = (e: any) => {
        const { name, value } = e.target;
        setsuiteData((prevState: any) => ({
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
            inputRef.current.style.width = `${Math.max(suiteData.name.length * 8, 50)}px`;
        }
    }, [suiteData.name]);

    // Handle save
    const handleSaveClick = async () => {
        setIsLoading(true)
        if (error) {
            return; // Don't allow save if there's an error
        }

        const formData = new FormData();
        formData.append("action", "wpulb_save_configuration");
        formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");
        formData.append("name", suiteData.name);
        formData.append("api_endpoint_url", suiteData.api_endpoint_url);
        formData.append("username", suiteData.username);
        formData.append("password", suiteData.password);
        formData.append("credential_type", suiteData.credential_type);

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

    return (
        <>
            <Box>
                <Box display={"flex"} flexDirection={"row"} alignItems="center">
                    <img
                        src="http://localhost/wordpress-crm-plus/wp-content/plugins/crm-connector-plus/assets/media/icons/Vtiger.png"
                        alt="Vtiger Icon"
                        style={{ width: '50px', height: '50px' }}
                    />
                    {/* {isEditable ? (
                        <TextField
                            sx={{ ml: 1, mt: 0.5 }}
                            value={suiteData.name}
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
                        <Typography sx={{ ml: 1 }}>{suiteData.name}</Typography>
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
                        value={suiteData.name}
                        onChange={(e) => handleChange(e)}
                        name="name"
                        error={
                            suiteData.name &&
                            Array.isArray(listData) &&
                            listData.some((item: any) => item.name === suiteData.name && item.id !== suiteData.id)
                        }
                        helperText={
                            suiteData.name &&
                                Array.isArray(listData) &&
                                listData.some((item: any) => item.name === suiteData.name && item.id !== suiteData.id)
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
                    <Typography sx={{ fontWeight: 'bold' }}>Enter Your CRM URL:</Typography>
                    <TextField
                        sx={{ width: "100%", mt: 1 }}
                        value={suiteData.api_endpoint_url}
                        name="api_endpoint_url" // Field name for CRM URL
                        onChange={handleChange}
                    />
                    <Typography sx={{ fontWeight: 'bold', mt: 1 }}>Enter Your username:</Typography>
                    <TextField
                        sx={{ width: "100%", mt: 1 }}
                        value={suiteData.username}
                        name="username" // Field name for username
                        onChange={handleChange}
                    />
                    <Typography sx={{ fontWeight: 'bold', mt: 1 }}>Enter password:</Typography>
                    <TextField
                        sx={{ width: "100%", mt: 1 }}
                        value={suiteData.password}
                        name="password" // Field name for Access Key
                        onChange={handleChange}
                    />
                </Box>

                <Box sx={{ mt: 2, display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                    <Typography sx={{ color: 'red' }}>
                        {showmessage}
                    </Typography>
                    <button
                        style={{
                            backgroundColor:
                                suiteData.name.trim() === "" ||
                                    suiteData.api_endpoint_url.trim() === "" ||
                                    suiteData.username.trim() === "" ||
                                    suiteData.password.trim() === "" ||
                                    (Array.isArray(listData) &&
                                        listData.some((item: any) => item.name === suiteData.name && item.id !== suiteData.id))
                                    ? "#B0B0B0"
                                    : "#30599F",
                            color: "white",
                            padding: "8px 16px",
                            border: "none",
                            borderRadius: "4px",
                            fontSize: "14px",
                            cursor:
                                suiteData.name.trim() === "" ||
                                    suiteData.api_endpoint_url.trim() === "" ||
                                    suiteData.username.trim() === "" ||
                                    suiteData.password.trim() === "" ||
                                    (Array.isArray(listData) &&
                                        listData.some((item: any) => item.name === suiteData.name && item.id !== suiteData.id))
                                    ? "not-allowed"
                                    : "pointer",
                        }}
                        onClick={handleSaveClick}
                        disabled={
                            suiteData.name.trim() === "" ||
                            suiteData.api_endpoint_url.trim() === "" ||
                            suiteData.username.trim() === "" ||
                            suiteData.password.trim() === "" ||
                            (Array.isArray(listData) &&
                                listData.some((item: any) => item.name === suiteData.name && item.id !== suiteData.id))
                        }
                    >
                        {isLoading ? "Saving..." : "Save Configure"}
                    </button>

                </Box>


            </Box>
        </>
    );
}
