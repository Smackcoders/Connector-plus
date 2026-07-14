import { Box, TextField, Typography } from "@mui/material";
import { useState, useEffect, useRef } from "react";
import { useSelector } from "react-redux";
import axios from "axios";

const data = {
    name: "",
    api_endpoint_url: "",
    username: "",
    password: "",
    credential_type: "freshsalescrm",
};

declare const smack_ccp_data: {
    ajax_url: string;
    nonce: string;
    admin_page_url: string;
    imagePath: string;
} | undefined;

export default function Freshsale() {
    const { editConfig } = useSelector((state: any) => state.config);
    const listData = useSelector((state: any) => state.config.listData) || []; // Ensure it's always an array

    const [freshData, setFreshData] = useState(() => editConfig || data);
    const [error, setError] = useState<string | null>(null);
    const [showMessage, setShowMessage] = useState<string | null>(null);
    const inputRef = useRef<HTMLInputElement>(null);
    const [isLoading, setIsLoading] = useState(false);

    console.log("%c showMessage:", "color: #99adcc", showMessage);

    const handleChange = (e: any) => {
        const { name, value } = e.target;
        setFreshData((prevState:any) => ({
            ...prevState,
            [name]: value,
        }));

        if (name === "name") {
            setError(null); // Clear error when name changes
        }
    };

    useEffect(() => {
        if (inputRef.current) {
            inputRef.current.style.width = `${Math.max(freshData.name.length * 8, 50)}px`;
        }
    }, [freshData.name]);

    const handleSaveClick = async () => {
        setIsLoading(true);
        if (error) return; // Prevent save if there's an error

        const formData = new FormData();
        formData.append("action", "wpulb_save_configuration");
        formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");
        formData.append("name", freshData.name);
        formData.append("api_endpoint_url", freshData.api_endpoint_url);
        formData.append("username", freshData.username);
        formData.append("password", freshData.password);
        formData.append("credential_type", freshData.credential_type);

        try {
            const response = await axios.post(smack_ccp_data?.ajax_url || "", formData, {
                headers: { "Content-Type": "multipart/form-data" },
            });

            console.log("%c response:", "color: #408059", response.data.success);
            if (response.data.success) {
                window.location.reload();
            } else {
                setShowMessage(response.data.message);
            }
        } catch (error) {
            console.error("Error during AJAX call:", error);
        } finally {
            setIsLoading(false);
        }
    };

    const isDuplicate = Array.isArray(listData) &&
        listData.some((item: any) => item.name === freshData.name && item.id !== freshData.id);

    const isDisabled =
        freshData.name.trim() === "" ||
        freshData.api_endpoint_url.trim() === "" ||
        freshData.username.trim() === "" ||
        freshData.password.trim() === "" ||
        isDuplicate;

    return (
        <Box>
            <Box display="flex" flexDirection="row" alignItems="center">
                <img
                    src={`${smack_ccp_data?.imagePath}/Vtiger.png`}
                    alt="Vtiger Icon"
                    style={{ width: "50px", height: "50px" }}
                />
                <TextField
                    placeholder="Enter the Name here"
                    value={freshData.name}
                    onChange={handleChange}
                    name="name"
                    error={isDuplicate}
                    helperText={isDuplicate ? "Name already exists!" : ""}
                />
            </Box>

            {error && <Typography sx={{ color: "red", mt: 1, fontSize: "12px" }}>{error}</Typography>}

            <Box sx={{ mt: 2 }}>
                <Typography sx={{ fontWeight: "bold" }}>Enter Your Domain URL:</Typography>
                <TextField sx={{ width: "100%", mt: 1 }} value={freshData.api_endpoint_url} name="api_endpoint_url" onChange={handleChange} />

                <Typography sx={{ fontWeight: "bold", mt: 1 }}>Enter Your UserName:</Typography>
                <TextField sx={{ width: "100%", mt: 1 }} value={freshData.username} name="username" onChange={handleChange} />

                <Typography sx={{ fontWeight: "bold", mt: 1 }}>Enter Your Password:</Typography>
                <TextField sx={{ width: "100%", mt: 1 }} value={freshData.password} name="password" onChange={handleChange} />
            </Box>

            <Box sx={{ mt: 2, display: "flex", justifyContent: "space-between", alignItems: "center" }}>
                <Typography sx={{ color: "red" }}>{showMessage}</Typography>
                <button
                    style={{
                        backgroundColor: isDisabled ? "#B0B0B0" : "#30599F",
                        color: "white",
                        padding: "8px 16px",
                        border: "none",
                        borderRadius: "4px",
                        fontSize: "14px",
                        cursor: isDisabled ? "not-allowed" : "pointer",
                    }}
                    onClick={handleSaveClick}
                    disabled={isDisabled}
                >
                    {isLoading ? "Saving..." : "Save Configure"}
                </button>
            </Box>
        </Box>
    );
}
