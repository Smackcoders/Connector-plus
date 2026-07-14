//Imports
import React, { useState, useEffect } from 'react';
import { Box, Tabs, Tab, Typography, Button, IconButton, Alert } from '@mui/material';
import SearchIcon from '@mui/icons-material/Search';
import CloseIcon from '@mui/icons-material/Close';
import SchemaIcon from '@mui/icons-material/Schema';
import SupportAgentIcon from '@mui/icons-material/SupportAgent';
import CRMConfiguration from './CRM-ConfigListpage';
import Select from 'react-select';
import axios from "axios";
import HelpdeskComponent from './HelpDeskComponents';
import { useSelector, useDispatch } from 'react-redux';
import { setEditConfig } from '../../Store/Slice/configurationSlice';
import ProviderForm from './ConfiguredComponents/ProviderFrom';
import { setSelectedProvider } from '../../Store/Slice/configurationSlice';


declare const smack_ccp_data: { ajax_url: string; nonce: string; admin_page_url: string; imagePath: string; callback_url: string } | undefined;

//Components
const Configuration: React.FC = () => {
    const { editConfig } = useSelector((state: any) => state.config);
    const { selectedProvider } = useSelector((state: any) => state.config);
    console.log('selectedProvider', 'color: #733d00', selectedProvider);
    const dispatch = useDispatch()
    interface CRMOption {
        label: string;
        value: string;
        icon: string;
    }

    //States
    const [selectedTab, setSelectedTab] = useState<string>('CRM Configuration');
    const [searchTerm, setSearchTerm] = useState<string>('');
    const [isModalOpen, setIsModalOpen] = useState<boolean>(false);
    const [selectedCRM, setSelectedCRM] = useState<string | null>("vtigercrm");;
    const [isConfigModalOpen, setisConfigModalOpen] = useState<boolean>(false);
    const [isHelpDeskModalOpen, setIsHelpDeskModalOpen] = useState<boolean>(false);
    const [selectedHelpDesk, setSelectedHelpDesk] = useState<string | null>(null);
    const [isHelpDeskConfigModalOpen, setisHelpDeskConfigModalOpen] = useState<boolean>(false);
    const [addonList, setAddonList] = useState<CRMOption[]>([]);
    const [HelpDeskaddon, setHelpDeskAddon] = useState<CRMOption[]>([]);
    const [configData, setConfigData] = useState<any>([]);


    console.log('addonList', 'color: #00a3cc', addonList);
    useEffect(() => {
        const filteredData = configData.filter((item: { type: string; }) =>
            (selectedTab === "CRM Configuration" && item.type === "crm") ||
            (selectedTab === "Helpdesk Configuration" && item.type === "helpdesk")
        );


        const formattedData = filteredData.map((item: { provider_name: any; id: any; status: string }) => ({
            label: (item.id === 'zoho_support' ? 'Zoho Desk' : item.provider_name) + (item.status === 'inactive' ? ' (Inactive - Please Activate)' : ''),
            value: item.id,
            isDisabled: item.status === 'inactive'
        }));

        // Sort to put Zoho first if it exists
        formattedData.sort((a: any, b: any) => {
            if (a.value.includes('zoho')) return -1;
            if (b.value.includes('zoho')) return 1;
            return 0;
        });

        setAddonList(formattedData);
    }, [selectedTab, configData]);
    useEffect(() => {
        if (editConfig) {
            // Detect helpdesk by credential_type or by domain_url or known provider names
            const helpdeskProviders = ['zoho_support', 'freshdesk', 'zendesk', 'vtiger_helpdesk'];
            const isHelpDesk =
                editConfig.credential_type === 'helpdesk' ||
                !!editConfig.domain_url ||
                helpdeskProviders.includes(editConfig.providername);

            if (isHelpDesk) {
                setSelectedCRM(null);
                setisHelpDeskConfigModalOpen(true);
                setisConfigModalOpen(false);
            } else {
                setSelectedCRM(null);
                setisConfigModalOpen(true);
                setisHelpDeskConfigModalOpen(false);
            }
        }
    }, [editConfig]);

    //handleactions

    const handleTabChange = (_event: React.SyntheticEvent, newValue: string) => {
        setSelectedTab(newValue);
    };

    const handleSearchChange = (event: React.ChangeEvent<HTMLInputElement>) => {
        setSearchTerm(event.target.value);
    };

    const handleAddCRM = async () => {
        setIsModalOpen(true);
        const formData = new FormData();
        formData.append("action", "smack_ccp_get_provider_fields");
        formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");
        try {
            const response = await axios({
                url: smack_ccp_data?.ajax_url,
                method: "post",
                data: formData,
                headers: { "Content-Type": "multipart/form-data" },
            });

            if (response.data.success) {

                setConfigData(response.data.data)
            }
        } catch (error) {
            console.error("Error during AJAX call:", error);
        }
    };

    const handleCloseModal = () => {

        setIsModalOpen(false);

    };

    const handleCloseConfigModal = () => {
        dispatch(setEditConfig(""))
        setisConfigModalOpen(false)
        dispatch(setSelectedProvider(""));
    };
    const handleContinue = () => {
        handleCloseModal();
        setisConfigModalOpen(true)
    };



    const handleHelpDesk = async () => {
        setIsHelpDeskModalOpen(true);
        const formData = new FormData();
        formData.append('action', "wpulb_get_active_help_addons_for_config");
        formData.append('securekey', smack_ccp_data?.nonce || 'default_nonce_value');
        try {
            const response = await axios({
                url: smack_ccp_data?.ajax_url,
                method: "post",
                data: formData,
                headers: { "Content-Type": "multipart/form-data" },
            });

            // Handle the response here if needed
            if (response.data.success) {
                // Extract and format options
                const optionsObj = response.data.response.addon_list[0]?.options || {};

                const formattedOptions: CRMOption[] = Object.values(optionsObj).map((option: any) => ({
                    label: option.label,
                    value: option.value,
                    icon: '' // You can add icons if needed
                }));

                setHelpDeskAddon(formattedOptions); // Set dropdown options
            }
        } catch (error) {
            console.error("Error during AJAX call:", error);
        }
    };

    const handleCloseHelpDesk = () => {
        setIsHelpDeskModalOpen(false);
    };
    const handleCloseHelpDeskConfigModal = () => {
        dispatch(setEditConfig(""))
        setisHelpDeskConfigModalOpen(false)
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
                <strong style={{ fontWeight: 600 }}>Step 1: Connect {selectedTab === "CRM Configuration" ? "CRM" : "Helpdesk"}:</strong> Start by adding your {selectedTab === "CRM Configuration" ? "CRM" : "Helpdesk"} credentials. Click the <strong style={{ fontWeight: 600 }}>{selectedTab === "CRM Configuration" ? "Add CRM" : "Add Helpdesk"}</strong> button below to select your provider and authorize the connection.
            </Alert>

            {/* Redesigned Tabs Section */}
            <Box sx={{
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                flexWrap: 'wrap',
                gap: 3,
                mb: 4
            }}>
                <Tabs
                    value={selectedTab}
                    onChange={handleTabChange}
                    variant="standard"
                    scrollButtons={false}
                    sx={{
                        minHeight: 'auto',
                        '& .MuiTabs-indicator': {
                            display: 'none',
                        },
                        '& .MuiTabs-flexContainer': {
                            gap: 0.5,
                            backgroundColor: '#f8fafc',
                            border: '1px solid #eaedf2',
                            padding: '4px',
                            borderRadius: '10px',
                        },
                        '& .MuiTab-root': {
                            textTransform: 'none',
                            fontSize: '13px',
                            fontWeight: 600,
                            minHeight: '36px',
                            padding: '6px 20px',
                            borderRadius: '6px',
                            color: '#50575e',
                            transition: 'all 0.2s ease',
                            minWidth: 'auto',
                            '&:hover': {
                                color: '#1d2327',
                                backgroundColor: '#f1f5f9'
                            },
                            '&.Mui-selected': {
                                color: '#1d2327',
                                backgroundColor: '#ffffff',
                                boxShadow: '0 1px 3px rgba(0,0,0,0.05)',
                            },
                        }
                    }}
                >
                    <Tab label="CRM Configuration" value="CRM Configuration" />
                    <Tab label="Helpdesk Configuration" value="Helpdesk Configuration" />
                </Tabs>

                <Box sx={{ display: 'flex', alignItems: 'center', gap: 2 }}>
                    <Box sx={{ position: 'relative' }}>
                        <SearchIcon sx={{
                            position: 'absolute',
                            left: '12px',
                            top: '50%',
                            transform: 'translateY(-50%)',
                            color: '#b2bec3',
                            fontSize: '18px'
                        }} />
                        <input
                            type="text"
                            placeholder="Search Credentials"
                            value={searchTerm}
                            onChange={handleSearchChange}
                            style={{
                                width: '240px',
                                height: '44px',
                                padding: '0 16px 0 40px',
                                border: '1px solid #eaedf2',
                                borderRadius: '8px',
                                fontSize: '13px',
                                backgroundColor: '#ffffff',
                                color: '#1d2327',
                                outline: 'none',
                                transition: 'all 0.2s ease',
                                fontWeight: 500
                            }}
                            onFocus={(e) => {
                                e.currentTarget.style.borderColor = '#3858e9';
                                e.currentTarget.style.boxShadow = '0 0 0 1px #3858e9';
                            }}
                            onBlur={(e) => {
                                e.currentTarget.style.borderColor = '#eaedf2';
                                e.currentTarget.style.boxShadow = 'none';
                            }}
                        />
                    </Box>
                    <Button
                        variant="contained"
                        startIcon={<span>+</span>}
                        sx={{
                            backgroundColor: '#3858e9',
                            height: '44px',
                            px: 3,
                            textTransform: 'none',
                            fontWeight: 600,
                            fontSize: '13px',
                            borderRadius: '8px',
                            boxShadow: 'none',
                            '&:hover': {
                                backgroundColor: '#2945ba',
                                boxShadow: 'none'
                            }
                        }}
                        onClick={handleAddCRM}
                    >
                        {selectedTab === "CRM Configuration" ? "Add CRM" : "Add Helpdesk"}
                    </Button>
                </Box>
            </Box>

            {/* List Components Wrapper */}
            <Box sx={{ mt: 2 }}>
                {selectedTab === "CRM Configuration" ? (
                    <CRMConfiguration searchTerm={searchTerm} />
                ) : (
                    <HelpdeskComponent searchTerm={searchTerm} />
                )}
            </Box>

            {/* Redesigned Modals */}
            {isModalOpen && (
                <Box sx={{
                    position: 'fixed', top: 0, left: 0, right: 0, bottom: 0,
                    backgroundColor: 'rgba(0, 0, 0, 0.4)',
                    backdropFilter: 'blur(4px)',
                    display: 'flex', justifyContent: 'center', alignItems: 'center',
                    zIndex: 9999
                }}>
                    <Box sx={{
                        backgroundColor: 'white',
                        p: 4,
                        borderRadius: '16px',
                        width: '440px',
                        boxShadow: '0 10px 30px rgba(0,0,0,0.1)'
                    }}>
                        <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', mb: 3 }}>
                            <Typography variant="h6" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '16px' }}>Add Credentials</Typography>
                            <IconButton onClick={handleCloseModal} sx={{ color: '#50575e', '&:hover': { color: '#1d2327', backgroundColor: '#f8fafc' } }}>
                                <CloseIcon />
                            </IconButton>
                        </Box>

                        <Typography variant="subtitle2" sx={{ color: '#50575e', mb: 1, fontWeight: 600, fontSize: '13px' }}>
                            {selectedTab === "CRM Configuration" ? "Choose Listed CRM" : "Choose Listed Helpdesk"}
                        </Typography>

                        <Select
                            options={addonList}
                            placeholder={selectedTab === "CRM Configuration" ? "Select a CRM" : "Select a Helpdesk"}
                            onChange={(selectedOption) => {
                                const selectedValue = selectedOption ? selectedOption.value : null;
                                if (selectedValue === 'vtigercrm') {
                                    alert("Vtiger CRM is currently inactive. Please use Zoho CRM.");
                                    return;
                                }
                                setSelectedCRM(selectedValue);
                                const fullData = configData.find((item: { id: string | null; }) => item.id === selectedValue);
                                setSelectedProvider(fullData || null);
                                dispatch(setSelectedProvider(fullData));
                            }}
                            isClearable
                            isSearchable
                            closeMenuOnSelect
                            isOptionDisabled={(option: any) => option.isDisabled}
                            styles={{
                                control: (base, state) => ({
                                    ...base,
                                    borderRadius: '8px',
                                    padding: '2px',
                                    fontSize: '13px',
                                    borderColor: state.isFocused ? '#3858e9' : '#eaedf2',
                                    boxShadow: state.isFocused ? '0 0 0 1px #3858e9' : 'none',
                                    '&:hover': { borderColor: state.isFocused ? '#3858e9' : '#cbd5e1' }
                                }),
                                input: (base) => ({ ...base, opacity: 0 }),
                                option: (base, state) => ({
                                    ...base,
                                    padding: '10px 16px',
                                    borderRadius: '6px',
                                    margin: '2px 8px',
                                    width: 'calc(100% - 16px)',
                                    fontSize: '13px',
                                    backgroundColor: state.isDisabled ? '#f8fafc' : (state.isSelected ? '#3858e9' : (state.isFocused ? '#f1f5f9' : 'transparent')),
                                    color: state.isDisabled ? '#9ca3af' : (state.isSelected ? '#fff' : '#1d2327'),
                                    fontWeight: state.data.value.includes('zoho') ? 600 : 500,
                                    cursor: state.isDisabled ? 'not-allowed' : 'pointer'
                                }),
                                menu: (base) => ({
                                    ...base,
                                    borderRadius: '8px',
                                    overflow: 'hidden',
                                    boxShadow: '0 4px 12px rgba(0,0,0,0.1)',
                                    marginTop: '4px'
                                })
                            }}
                        />

                        <Box sx={{ display: 'flex', justifyContent: 'flex-end', mt: 4 }}>
                            <Button
                                variant="contained"
                                disabled={!selectedCRM}
                                sx={{
                                    borderRadius: '8px',
                                    textTransform: 'none',
                                    fontWeight: 600,
                                    fontSize: '13px',
                                    boxShadow: 'none',
                                    px: 4,
                                    py: 1,
                                    backgroundColor: '#3858e9',
                                    '&:hover': { backgroundColor: '#2945ba', boxShadow: 'none' },
                                    '&.Mui-disabled': { backgroundColor: '#f8fafc', color: '#9ca3af', border: '1px solid #eaedf2' }
                                }}
                                onClick={handleContinue}
                            >
                                Continue
                            </Button>
                        </Box>
                    </Box>
                </Box>
            )}

            {isConfigModalOpen && (
                <Box sx={{
                    position: 'fixed', top: 0, left: 0, right: 0, bottom: 0,
                    backgroundColor: 'rgba(0, 0, 0, 0.4)',
                    backdropFilter: 'blur(4px)',
                    display: 'flex', justifyContent: 'center', alignItems: 'center',
                    zIndex: 9999
                }}>
                    <Box sx={{
                        backgroundColor: 'white',
                        p: 4,
                        borderRadius: '16px',
                        width: (() => {
                            try {
                                const f = selectedProvider?.fields ? JSON.parse(selectedProvider.fields) : [];
                                return Array.isArray(f) && f.length > 4 ? '640px' : '520px';
                            } catch { return '520px'; }
                        })(),
                        maxHeight: '90vh',
                        overflowY: 'auto',
                        boxShadow: '0 10px 30px rgba(0,0,0,0.1)'
                    }}>
                        <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', mb: 3 }}>
                            <Typography variant="h6" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '16px' }}>
                                {editConfig ? 'Edit Credentials' : 'Add Credentials'}
                            </Typography>
                            <IconButton onClick={handleCloseConfigModal} sx={{ color: '#50575e', '&:hover': { color: '#1d2327', backgroundColor: '#f8fafc' } }}>
                                <CloseIcon />
                            </IconButton>
                        </Box>
                        <ProviderForm />
                    </Box>
                </Box>
            )}

            {isHelpDeskConfigModalOpen && (
                <Box sx={{
                    position: 'fixed', top: 0, left: 0, right: 0, bottom: 0,
                    backgroundColor: 'rgba(0, 0, 0, 0.4)',
                    backdropFilter: 'blur(4px)',
                    display: 'flex', justifyContent: 'center', alignItems: 'center',
                    zIndex: 9999
                }}>
                    <Box sx={{
                        backgroundColor: 'white',
                        p: 4,
                        borderRadius: '16px',
                        width: '520px',
                        maxHeight: '90vh',
                        overflowY: 'auto',
                        boxShadow: '0 10px 30px rgba(0,0,0,0.1)'
                    }}>
                        <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', mb: 3 }}>
                            <Typography variant="h6" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '16px' }}>
                                {editConfig ? 'Edit HelpDesk' : 'Add HelpDesk'}
                            </Typography>
                            <IconButton onClick={handleCloseHelpDeskConfigModal} sx={{ color: '#50575e', '&:hover': { color: '#1d2327', backgroundColor: '#f8fafc' } }}>
                                <CloseIcon />
                            </IconButton>
                        </Box>
                        <ProviderForm />
                    </Box>
                </Box>
            )}
        </Box>
    );
};

export default Configuration;
