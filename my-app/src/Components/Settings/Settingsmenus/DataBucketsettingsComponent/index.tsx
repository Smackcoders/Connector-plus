import { Box, Typography, Checkbox, FormControlLabel, Button, IconButton, Dialog, DialogTitle, DialogContent, DialogActions, TextField, InputLabel, FormControl, Select, MenuItem, Switch } from "@mui/material";
import DeleteIcon from "@mui/icons-material/Delete";
import CloseIcon from '@mui/icons-material/Close';
import { useState } from "react";

export default function DataBucketSettings() {
    const [modelOpen, setIsModelOpen] = useState(false)
    const [fieldType, setFieldType] = useState('');
    const [groupType, setGroupType] = useState('');
    const [isEnabled, setIsEnabled] = useState(false); // State to control the toggle switch

    // const field = {
    //     "Basic Information": ["First Name", "Last Name", "Email", "Street"],
    //     "Group 1": ["Mobile", "Country", "City", "Pincode"],
    //     "Group 2": ["Native", "Language", "Nationality", "Zipcode"]
    // };
    const fields = {
        "Basic Information": [
            "First Name",
            "Last Name",
            "Email",
            "Street"
        ],
        "Group 1": [
            "Mobile",
            "Country",
            "City",
            "Pincode"
        ],
        "Group 2": [
            "Native",
            "Language",
            "Nationality",
            "Zipcode"
        ]
    };

    const [hoveredField, setHoveredField] = useState(null);

    const handleMouseEnter = (field: any) => {
        setHoveredField(field);
    };

    const handleMouseLeave = () => {
        setHoveredField(null);
    };
    const handleAddClick = () => {
        setIsModelOpen(true)
    };
    const handleToggleChange = (event: any) => {
        setIsEnabled(event.target.checked); // Toggle the state on/off
    };
    return (
        <>
            <Box sx={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '16px' }}>
                <Typography variant="body1" sx={{ fontWeight: 'bold' }}>
                    Data Bucket Field
                </Typography>
                <Button
                    variant="contained"
                    sx={{ backgroundColor: '#30599F', height: '30px' }}
                    onClick={handleAddClick}
                >
                    Add New Fields
                </Button>
            </Box>

            <Box mt={3}>
                {Object.entries(fields).map(([group, groupFields]) => (
                    <Box
                        key={group}
                        mb={2}
                        p={2}
                        sx={{
                            border: "1px solid rgba(188, 188, 188, 0.5)",
                            borderRadius: "8px",
                            backgroundColor: "#FAFAFA"
                        }}
                    >
                        <Typography variant="body1" sx={{ fontWeight: "bold", mb: 1, }}>
                            {group}
                        </Typography>
                        <Box sx={{ display: 'flex', flexWrap: 'wrap', gap: '16px' }}>
                            {groupFields.map((field) => (
                                <Box
                                    key={field}
                                    sx={{
                                        display: 'flex',
                                        alignItems: 'center',
                                        whiteSpace: 'nowrap'
                                    }}
                                    onMouseEnter={() => handleMouseEnter(field)}
                                    onMouseLeave={handleMouseLeave}
                                >
                                    <FormControlLabel
                                        sx={{ color: '#5e5e5e', marginRight: '4px' }}
                                        control={<Checkbox />}
                                        label={field}
                                    />
                                    <IconButton
                                        sx={{
                                            visibility: hoveredField === field ? 'visible' : 'hidden',
                                            color: 'red'
                                        }}
                                    >
                                        <DeleteIcon />
                                    </IconButton>
                                </Box>
                            ))}
                        </Box>
                    </Box>
                ))}
            </Box>
            <Dialog open={modelOpen} onClose={() => setIsModelOpen(false)} fullWidth maxWidth="sm">
                <DialogTitle sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                    Add New Field
                    <IconButton onClick={() => setIsModelOpen(false)}>
                        <CloseIcon />
                    </IconButton>
                </DialogTitle>

                <DialogContent sx={{ display: 'flex', flexDirection: 'column', gap: 2, padding: 3 }}>
                    <Typography>Enter Field Label</Typography>
                    <TextField variant="outlined" fullWidth />

                    {/* Field Type Dropdown */}
                    <Typography>Field Type</Typography>
                    <FormControl fullWidth variant="outlined">
                        <InputLabel>Type</InputLabel>
                        <Select
                            value={fieldType}
                            onChange={(e) => setFieldType(e.target.value)}
                            label="Type"
                        >
                            <MenuItem value="Text">Text</MenuItem>
                            <MenuItem value="Number">Number</MenuItem>
                            <MenuItem value="Email">Email</MenuItem>
                            {/* Add more field types as required */}
                        </Select>
                    </FormControl>

                    {/* Group Type Dropdown */}
                    <Typography>Group Type</Typography>
                    <FormControl fullWidth variant="outlined">
                        <InputLabel>Description</InputLabel>
                        <Select
                            value={groupType}
                            onChange={(e) => setGroupType(e.target.value)}
                            label="Description"
                        >
                            <MenuItem value="Group 1">Group 1</MenuItem>
                            <MenuItem value="Group 2">Group 2</MenuItem>
                            <MenuItem value="Group 3">Group 3</MenuItem>
                            {/* Add more group types as required */}
                        </Select>
                    </FormControl>

                    {/* Toggle Switch */}
                    <Typography>Active</Typography>
                    <FormControlLabel
                        control={<Switch checked={isEnabled} onChange={handleToggleChange} />}
                        label={isEnabled ? "Actived" : "InActive"}
                    />
                </DialogContent>

                <DialogActions sx={{ mb: 2 }}>
                    <Button variant="contained" sx={{ backgroundColor: '#30599F' }}>
                        Save
                    </Button>
                </DialogActions>
            </Dialog>
        </>
    );
}
