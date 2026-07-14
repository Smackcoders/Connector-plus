import { Typography, Select, MenuItem, TextField, FormControl, InputLabel, Switch, Button, Box } from "@mui/material";
import { useState } from "react";

export default function DefaultForm() {
    const [dropdownValue, setDropdownValue] = useState('');
    const [textFieldValue, setTextFieldValue] = useState('');
    const [isCaptchaEnabled, setIsCaptchaEnabled] = useState(false);

    const handleDropdownChange = (event: any) => {
        setDropdownValue(event.target.value);
    };

    const handleTextFieldChange = (event: any) => {
        setTextFieldValue(event.target.value);
    };

    const handleSwitchChange = () => {
        setIsCaptchaEnabled(!isCaptchaEnabled);
    };

    const handleSave = () => {
        // Add save functionality here
        console.log("Form Data Saved", { dropdownValue, textFieldValue, isCaptchaEnabled });
    };

    return (
        <>
            <Typography variant="body1" sx={{ fontWeight: 'bold', backgroundColor: '#E0F7FA', padding: '8px' }}>
                Default Form Log & Captcha Settings
            </Typography>

            {/* Dropdown */}
            <Typography mt={5}>Which Notification Do You Need?</Typography>
            <FormControl fullWidth variant="outlined" sx={{ marginTop: '16px' }}>
                <InputLabel>Select...</InputLabel>
                <Select
                    value={dropdownValue}
                    onChange={handleDropdownChange}
                    label="Choose Option"
                >
                    <MenuItem value="Option 1">Option 1</MenuItem>
                    <MenuItem value="Option 2">Option 2</MenuItem>
                    <MenuItem value="Option 3">Option 3</MenuItem>
                </Select>
            </FormControl>

            {/* Email Input */}
            <Typography sx={{ marginTop: '16px' }}>Specify Email</Typography>
            <TextField
                variant="outlined"
                fullWidth
                sx={{ marginTop: '8px' }}
                value={textFieldValue}
                onChange={handleTextFieldChange}
            />

            {/* Switch for Captcha */}
            <Box sx={{ display: 'flex', alignItems: 'center', marginTop: '16px' }}>
                <Typography sx={{ marginRight: '8px' }}>Do you want to enable the Captcha?</Typography>
                <Switch checked={isCaptchaEnabled} onChange={handleSwitchChange} />
            </Box>

            {/* Save Button */}
            <Box sx={{ display: 'flex', justifyContent: 'flex-end', marginTop: '16px' }}>
                <Button
                    variant="contained"
                    sx={{ backgroundColor: '#30599F' }}
                    onClick={handleSave}
                >
                    Save
                </Button>
            </Box>
        </>
    );
}
