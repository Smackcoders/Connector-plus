
import React, { useEffect, useState } from 'react';
import {
  Box,
  Typography,
  IconButton,
  Divider,
  CircularProgress,
  Button,
  Stack,
  Tooltip
} from '@mui/material';
import MoreVertIcon from '@mui/icons-material/MoreVert';
import { useDispatch } from 'react-redux';
import {
  setEditConfig,
  setListData,
  setSelectedProvider
} from '../../../Store/Slice/configurationSlice';
import axios from "axios";
import EditIcon from '@mui/icons-material/Edit';
import DeleteIcon from '@mui/icons-material/Delete';
import PowerSettingsNewIcon from '@mui/icons-material/PowerSettingsNew';
import { showNotification } from '../../../Store/Slice/notificationSlice';

declare const smack_ccp_data: {
  ajax_url: string;
  nonce: string;
  admin_page_url: string;
  imagePath: string;
};

interface CRMConfigurationProps {
  searchTerm: string;
}

const CRMConfiguration: React.FC<CRMConfigurationProps> = ({ searchTerm }) => {
  const dispatch = useDispatch();

  const [anchorEl, setAnchorEl] = useState<null | HTMLElement>(null);
  const [selectedId, setSelectedId] = useState<number | null>(null);
  const [crmListData, setCrmListData] = useState<any[]>([]);
  const [helpdeskListData, setHelpdeskListData] = useState<any[]>([]); // ✅ Needed
  const [loading, setLoading] = useState<boolean>(true);

  const openMenu = Boolean(anchorEl);

  useEffect(() => {
    fetchCRMData();
    // fetchHelpdeskData(); // Call this only if Helpdesk data needed here
  }, []);

  const handleClick = (event: React.MouseEvent<HTMLElement>, id: number) => {
    setAnchorEl(event.currentTarget);
    setSelectedId(id);
  };

  const handleClose = () => {
    setAnchorEl(null);
    setSelectedId(null);
  };

  const handleEdit = (id: number) => {
    const selectedData = crmListData.find((item) => item.id === id);
    if (selectedData) {
      dispatch(setEditConfig(selectedData));
      const providerData = {
        id: String(selectedData.provider_id || selectedData.id),
        provider_name: selectedData.providername,
        type: selectedData.credential_type,
        fields: JSON.stringify(selectedData.fields),
        auth_type: 'basic_auth',
        status: 'active',
      };
      dispatch(setSelectedProvider(providerData));
    }
    handleClose();
  };

  const handleDelete = async (id: number) => {
    if (!window.confirm("Are you sure you want to delete this configuration?")) return;

    const formData = new FormData();
    formData.append("action", "smack_ccp_delete_credential");
    formData.append("securekey", smack_ccp_data?.nonce || "");
    formData.append("id", String(id));

    try {
      const response = await axios.post(smack_ccp_data?.ajax_url || "", formData);
      if (response.data?.success) {
        dispatch(showNotification({ message: "Deleted successfully!", severity: "success" }));
        fetchCRMData();
      } else {
        dispatch(showNotification({ 
            message: "Delete failed: " + (response.data?.data?.message || response.data?.message), 
            severity: "error" 
        }));
      }
    } catch (error) {
      console.error("Error during Delete call:", error);
    }
    handleClose();
  };

  const handleToggleStatus = async (id: number) => {
    const formData = new FormData();
    formData.append("action", "smack_ccp_toggle_status");
    formData.append("securekey", smack_ccp_data?.nonce || "");
    formData.append("credentials_id", String(id));

    try {
      const response = await axios.post(smack_ccp_data?.ajax_url || "", formData);
      if (response.data?.success) {
        fetchCRMData();
        dispatch(showNotification({ message: "Status updated successfully!", severity: "success" }));
      } else {
        const errMsg = response.data?.data?.message || response.data?.message || "Unknown error occurred while updating status.";
        dispatch(showNotification({ message: "Status update failed: " + errMsg, severity: "error" }));
      }
    } catch (error) {
      console.error("Error during Toggle Status call:", error);
      dispatch(showNotification({ message: "A network error occurred. Please check your connection.", severity: "error" }));
    }
  };

  const filteredData = crmListData.filter(
    (item) =>
      item.credential_type?.toLowerCase().includes(searchTerm.toLowerCase()) ||
      item.name?.toLowerCase().includes(searchTerm.toLowerCase())
  );

  const fetchCRMData = async () => {
    setLoading(true);
    const formData = new FormData();
    formData.append("action", "smack_ccp_get_credentials");
    formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");
    formData.append("type", "crm"); // Only fetch CRM

    try {
      const response = await axios.post(smack_ccp_data?.ajax_url || "", formData, {
        headers: { "Content-Type": "multipart/form-data" },
      });

      if (response.data?.success && Array.isArray(response.data.data)) {
        const parsedData = response.data.data.map((item: any) => {
          let credentials = {};
          try {
            credentials = typeof item.credentials === "string" ? JSON.parse(item.credentials) : item.credentials;
          } catch (e) { console.error("Error parsing credentials", e); }

          let name = item.name;
          try {
            name = typeof item.name === "string" ? JSON.parse(item.name) : item.name;
          } catch (e) { }

          return {
            ...(credentials || {}),
            id: parseInt(item.id),
            name: name,
            credential_type: item.type || 'unknown',
            createdtime: item.created_at,
            updatedtime: item.updated_at,
            status: item.status,
            providername: item.provider_name,
            fields: "fields" in item ? (typeof item.fields === "string" ? JSON.parse(item.fields) : item.fields) || [] : [],
          };
        });

        setCrmListData(parsedData);
        dispatch(setListData(parsedData));
      } else {
        console.warn("Unexpected response:", response.data);
      }
    } catch (error) {
      console.error("Error during CRM AJAX call:", error);
    } finally {
      setLoading(false);
    }
  };






  useEffect(() => {
    fetchCRMData();
  }, []);

  console.log('%c filteredData:', 'color: #1d3f73', filteredData);
  const formatDate = (dateString: string) => {
    const date = new Date(dateString);
    return date.toLocaleDateString("en-GB"); // Converts to "DD/MM/YYYY"
  };
  const truncateText = (text: string, maxLength: number) => {
    return text.length > maxLength ? text.substring(0, maxLength) + '...' : text;
  };

  console.log('crmListData', 'color: #aa00ff', crmListData);


  return (

    <Box sx={{ p: { xs: 1, md: 2 } }}>
      {loading ? (
        <Box sx={{ display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', minHeight: '300px', gap: 3 }}>
            <Box sx={{ 
                width: 60, 
                height: 60, 
                borderRadius: '50%', 
                border: '4px solid rgba(56, 88, 233, 0.1)', 
                borderTop: '4px solid #3858e9', 
                animation: 'spin 1s cubic-bezier(0.68, -0.55, 0.27, 1.55) infinite' 
            }} />
            <Typography variant="h6" sx={{ color: '#2d3436', fontWeight: 700, letterSpacing: '-0.01em' }}>
                Loading your configurations...
            </Typography>
            <style>
                {`@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }`}
            </style>
        </Box>
      ) : (
        filteredData.length === 0 ? (
          <Box sx={{ 
              display: 'flex', 
              flexDirection: 'column', 
              alignItems: 'center', 
              justifyContent: 'center', 
              minHeight: '300px',
              backgroundColor: '#f8f9fa',
              borderRadius: '24px',
              border: '2px dashed #dfe6e9'
          }}>
            <Typography variant="h6" sx={{ color: '#b2bec3', fontWeight: 600 }}>
              No Credentials Found
            </Typography>
          </Box>
        ) : (
          <Box sx={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(320px, 1fr))', gap: 4, width: '100%' }}>
            {filteredData.map((item) => (
              <Box
                key={item.id}
                sx={{
                  display: 'flex',
                  flexDirection: 'column',
                  padding: '24px',
                  borderRadius: '12px',
                  backgroundColor: '#ffffff',
                  border: '1px solid #eaedf2',
                  boxShadow: 'none',
                  transition: 'all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275)',
                  position: 'relative',
                  overflow: 'hidden',
                  '&:hover': {
                    boxShadow: '0 20px 40px rgba(56, 88, 233, 0.08)',
                    transform: 'translateY(-8px)',
                    borderColor: 'rgba(56, 88, 233, 0.2)'
                  },
                  '&::before': {
                    content: '""',
                    position: 'absolute',
                    top: 0,
                    left: 0,
                    width: '100%',
                    height: '4px',
                    background: item.status === 'active' ? 'linear-gradient(90deg, #3858e9, #60a5fa)' : '#dfe6e9',
                  }
                }}
              >
                {item.status !== 'active' && (
                  <Box sx={{
                    position: 'absolute',
                    top: '16px',
                    right: '16px',
                    backgroundColor: '#fab1a0',
                    color: '#d63031',
                    px: 1.5,
                    py: 0.5,
                    borderRadius: '8px',
                    fontSize: '11px',
                    fontWeight: 800,
                    letterSpacing: '0.05em',
                    zIndex: 2,
                  }}>
                    INACTIVE
                  </Box>
                )}

                <Box sx={{ display: 'flex', alignItems: 'center', gap: 2.5, mb: 3 }}>
                    <Box sx={{ 
                        width: 48, 
                        height: 48, 
                        borderRadius: '12px', 
                        overflow: 'hidden',
                        backgroundColor: '#f8fafc',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        border: '1px solid #eaedf2',
                        p: 1
                    }}>
                      <img
                        src={`${smack_ccp_data?.imagePath}/${item.providername === 'vtiger' ? 'Vtiger.png' :
                          item.providername === 'suite' ? 'Suitecrm.png' :
                            item.providername === 'zoho' ? 'Zoho_CRM.png' :
                              item.providername === 'salesforce' ? 'Salesforce.png' :
                                item.providername === 'joforcecrm' ? 'joforce.png' :
                                  item.providername === 'freshsales' ? 'Freshsales.png' :
                                    'Vtiger.png'
                          }`}
                        alt={`${item.name} icon`}
                        style={{ width: '100%', height: '100%', objectFit: 'contain' }}
                      />
                    </Box>
                    <Box>
                        <Typography variant="h6" sx={{ fontWeight: 600, fontSize: '16px', color: '#1d2327', mb: 0.5 }}>
                          {truncateText(item.name, 20)}
                        </Typography>
                        <Box sx={{ display: 'flex', alignItems: 'center', gap: 1 }}>
                            <Box sx={{ width: 6, height: 6, borderRadius: '50%', backgroundColor: item.status === 'active' ? '#10b981' : '#9ca3af' }} />
                            <Typography variant="caption" sx={{ color: '#50575e', fontWeight: 600, textTransform: 'uppercase', letterSpacing: '0.05em', fontSize: '11px' }}>
                                {item.status === 'active' ? 'Online' : 'Offline'}
                            </Typography>
                        </Box>
                    </Box>
                </Box>
                
                <Box sx={{ 
                    display: 'grid', 
                    gridTemplateColumns: '1fr 1fr', 
                    gap: 2, 
                    mb: 4,
                    p: 2,
                    backgroundColor: '#f8fafc',
                    border: '1px solid #eaedf2',
                    borderRadius: '8px'
                }}>
                    <Box>
                        <Typography variant="caption" sx={{ color: '#50575e', fontWeight: 600, display: 'block', mb: 0.5, textTransform: 'uppercase', fontSize: '11px' }}>Type</Typography>
                        <Typography variant="body2" sx={{ color: '#1d2327', fontWeight: 600, fontSize: '13px' }}>{truncateText(item.credential_type, 15)}</Typography>
                    </Box>
                    <Box>
                        <Typography variant="caption" sx={{ color: '#50575e', fontWeight: 600, display: 'block', mb: 0.5, textTransform: 'uppercase', fontSize: '11px' }}>Created</Typography>
                        <Typography variant="body2" sx={{ color: '#1d2327', fontWeight: 600, fontSize: '13px' }}>{formatDate(item.createdtime)}</Typography>
                    </Box>
                    <Box sx={{ gridColumn: 'span 2' }}>
                        <Typography variant="caption" sx={{ color: '#50575e', fontWeight: 600, display: 'block', mb: 0.5, textTransform: 'uppercase', fontSize: '11px' }}>Last Updated</Typography>
                        <Typography variant="body2" sx={{ color: '#1d2327', fontWeight: 600, fontSize: '13px' }}>{formatDate(item.updatedtime)}</Typography>
                    </Box>
                </Box>
                
                <Stack direction="row" spacing={1.5} sx={{ mt: 'auto' }}>
                  <Button 
                    fullWidth
                    variant="outlined"
                    startIcon={<EditIcon sx={{ fontSize: '18px !important' }} />}
                    onClick={() => handleEdit(item.id)}
                    sx={{ 
                        textTransform: 'none', 
                        fontSize: '13px', 
                        fontWeight: 600, 
                        borderRadius: '8px', 
                        borderColor: '#eaedf2', 
                        color: '#50575e',
                        py: 0.75,
                        '&:hover': {
                            borderColor: '#3858e9',
                            color: '#3858e9',
                            backgroundColor: '#f8fafc'
                        }
                    }}
                  >
                    Edit
                  </Button>
                  
                  <Button 
                    fullWidth
                    variant="outlined"
                    startIcon={<PowerSettingsNewIcon sx={{ fontSize: '18px !important' }} />}
                    onClick={() => handleToggleStatus(item.id)}
                    sx={{ 
                      textTransform: 'none', 
                      fontSize: '13px', 
                      fontWeight: 600,
                      borderRadius: '8px',
                      borderColor: item.status === 'active' ? '#10b981' : '#eaedf2', 
                      color: item.status === 'active' ? '#10b981' : '#50575e',
                      py: 0.75,
                      '&:hover': {
                        backgroundColor: '#f8fafc',
                        borderColor: item.status === 'active' ? '#059669' : '#eaedf2',
                        color: item.status === 'active' ? '#059669' : '#1d2327'
                      }
                    }}
                  >
                    {item.status === 'active' ? "Inactivate" : "Activate"}
                  </Button>

                  <IconButton 
                    onClick={() => handleDelete(item.id)}
                    sx={{ 
                        borderRadius: '8px', 
                        backgroundColor: '#fee2e2', 
                        color: '#ef4444',
                        p: 1.25,
                        '&:hover': {
                            backgroundColor: '#ef4444',
                            color: '#fff'
                        }
                    }}
                  >
                    <DeleteIcon sx={{ fontSize: '18px' }} />
                  </IconButton>
                </Stack>
              </Box>
            ))}
          </Box>
        )
      )}
    </Box>
  );
};

export default CRMConfiguration;
