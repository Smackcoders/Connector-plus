import { useState } from 'react';
import { Box, Typography, Alert } from "@mui/material";
import SettingsIcon from '@mui/icons-material/Settings';

// import DataBucketMigration from "./Settingsmenus/DataBucketMigrationComponent";
import DataBucketSettings from "./Settingsmenus/DataBucketsettingsComponent";
import DefaultForm from "./Settingsmenus/DefaultFormComponent";
import GroupSetting from "./Settingsmenus/GroupSettingComponent";
import License from "./Settingsmenus/LicenseComponent";
// import MarketPlace from "./Settingsmenus/MarketplaceComponent";

export default function Settings() {
    const [selectedMenu, setSelectedMenu] = useState("Data Buckets Settings");

    const menuItems = [
        "Data Buckets Settings",
        "Default form settings",
        "Group settings",
        // "Data Bucket Migration",
        // "Marketplace",
        "License"
    ];

    // Function to render the selected component
    const renderSelectedComponent = () => {
        switch (selectedMenu) {
            case "Data Buckets Settings":
                return <DataBucketSettings />;
            case "Default form settings":
                return <DefaultForm />;
            case "Group settings":
                return <GroupSetting />;
            // case "Data Bucket Migration":
            //     return <DataBucketMigration />;
            // case "Marketplace":
            //     return <MarketPlace />;
            case "License":
                return <License />;
            default:
                return <Typography variant="body1">Select a menu item</Typography>;
        }
    };

    return (
        <Box sx={{ width: '100%' }}>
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
                <strong style={{ fontWeight: 600 }}>Settings:</strong> Manage your plugin license and global configuration here. Ensure your license is active to receive updates and support.
            </Alert>
            <License />
        </Box>
    );
}
