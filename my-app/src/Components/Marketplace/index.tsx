import React, { useEffect, useState } from 'react';
import axios from 'axios';
import {
  Box,
  Button,
  Card,
  CardContent,
  CardActions,
  Typography,
  TextField,
  CircularProgress,
  Snackbar,
  Alert,
  Divider,
  Chip,
  Tooltip,
  InputAdornment
} from '@mui/material';
import LockIcon from '@mui/icons-material/Lock';
import SearchIcon from '@mui/icons-material/Search';
import CheckCircleOutlineIcon from '@mui/icons-material/CheckCircleOutline';
import DownloadForOfflineIcon from '@mui/icons-material/DownloadForOffline';
import SettingsSuggestIcon from '@mui/icons-material/SettingsSuggest';
import HubIcon from '@mui/icons-material/Hub';
import DescriptionIcon from '@mui/icons-material/Description';

// From wp_localize_script
declare const smack_ccp_data: {
  ajax_url: string;
  nonce: string;
  admin_url: string;
};

type ProductItem = {
  name: string;
  type: string;
  status: string;
  slug?: string;
  is_premium?: boolean;
};

const categories = ['All', 'CRM', 'Helpdesk', 'Forms'];

const Marketplace: React.FC = () => {
  const [selectedCategory, setSelectedCategory] = useState('All');
  const [searchText, setSearchText] = useState('');
  const [products, setProducts] = useState<ProductItem[]>([]);
  const [loading, setLoading] = useState(true);

  const [snackOpen, setSnackOpen] = useState(false);
  const [snackMessage, setSnackMessage] = useState('');
  const [snackSeverity, setSnackSeverity] = useState<'success' | 'error' | 'info'>('success');

  const fetchMarketplaceItems = async () => {
    setLoading(true);
    const formData = new FormData();
    formData.append("action", "smack_ccp_get_marketplace_items");
    formData.append("nonce", smack_ccp_data.nonce);

    try {
      const response = await axios.post(smack_ccp_data.ajax_url, formData);
      if (response.data.success) {
        setProducts(response.data.data.items || []);
      } else {
        console.error('Marketplace fetch failed:', response.data);
      }
    } catch (error) {
      console.error('AJAX Error:', error);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchMarketplaceItems();
  }, []);

  const filteredProducts = products.filter((product) => {
    const type = product.type?.toLowerCase();
    const matchCategory = selectedCategory === 'All' || selectedCategory.toLowerCase() === type;
    const matchSearch = product.name.toLowerCase().includes(searchText.toLowerCase());
    return matchCategory && matchSearch;
  });

  const getButtonProps = (product: ProductItem) => {
    const isIntegration = ['crm', 'helpdesk'].includes(product.type.toLowerCase());
    switch (product.status) {
      case 'active':
        return {
          label: isIntegration ? 'Configure' : 'Deactivate',
          color: isIntegration ? 'primary' : 'warning' as const,
          actionType: isIntegration ? 'configure' : 'deactivate',
          icon: isIntegration ? <SettingsSuggestIcon fontSize="small" /> : <CheckCircleOutlineIcon fontSize="small" />
        };
      case 'inactive':
        return { label: 'Activate', color: 'success' as const, actionType: 'activate', icon: <CheckCircleOutlineIcon fontSize="small" /> };
      case 'not_installed':
      default:
        return { label: 'Install', color: 'primary' as const, actionType: 'install', icon: <DownloadForOfflineIcon fontSize="small" /> };
    }
  };

  const handlePluginAction = async (product: ProductItem) => {
    // Block premium items
    if (product.is_premium) {
      setSnackMessage('🔒 This is a Premium feature. Please upgrade your license to unlock it.');
      setSnackSeverity('info');
      setSnackOpen(true);
      return;
    }

    const props = getButtonProps(product);
    const actionType = props.actionType;

    if (actionType === 'configure') {
      window.location.href = `${smack_ccp_data.admin_url}admin.php?page=crm-connector-plus-configuration`;
      return;
    }
    if (actionType === 'install') {
      const slug = product.slug || product.name.toLowerCase().replace(/\s+/g, '-');
      window.location.href = `${smack_ccp_data.admin_url}plugin-install.php?s=${slug}&tab=search&type=term`;
      return;
    }

    const formData = new FormData();
    formData.append("action", "smack_ccp_handle_marketplace_action");
    formData.append("securekey", smack_ccp_data.nonce);
    formData.append("slug", product.slug || "");
    formData.append("action_type", actionType);

    try {
      setSnackMessage(`${actionType === 'activate' ? 'Activating' : 'Deactivating'} ${product.name}...`);
      setSnackSeverity('info');
      setSnackOpen(true);

      const resp = await axios.post(smack_ccp_data.ajax_url, formData);
      if (resp.data?.success) {
        setSnackMessage(resp.data.data?.message || `Successfully ${actionType}d!`);
        setSnackSeverity('success');
        fetchMarketplaceItems();
      } else {
        setSnackMessage(resp.data?.data?.message || resp.data?.message || "Action failed.");
        setSnackSeverity('error');
      }
    } catch (e) {
      console.error("Marketplace Action Error:", e);
      setSnackMessage("A network error occurred.");
      setSnackSeverity('error');
    }
    setSnackOpen(true);
  };

  // Shared card renderer
  const renderCard = (product: ProductItem, index: number, prefix: string) => {
    const { label, actionType, icon } = getButtonProps(product);
    const isPremium = !!product.is_premium;

    return (
      <Box key={`${prefix}-${index}`} sx={{ height: '100%' }}>
        <Card
          elevation={0}
          sx={{
            borderRadius: '12px',
            border: '1px solid #eaedf2',
            background: isPremium ? '#fcfdff' : '#ffffff',
            transition: 'all 0.2s ease',
            height: '100%',
            display: 'flex',
            flexDirection: 'column',
            position: 'relative',
            overflow: 'hidden',
            '&:hover': {
              transform: 'translateY(-2px)',
              boxShadow: '0 4px 12px rgba(0,0,0,0.05)',
              borderColor: '#3858e9',
            },
          }}
        >
          {/* Premium Lock Overlay */}
          {isPremium && (
            <Box sx={{
              position: 'absolute',
              top: 12,
              right: 12,
              backgroundColor: '#3858e9',
              borderRadius: '20px',
              px: 1.2,
              py: 0.5,
              display: 'flex',
              alignItems: 'center',
              gap: 0.5,
              zIndex: 2,
            }}>
              <LockIcon sx={{ fontSize: 12, color: '#fff' }} />
              <Typography sx={{ fontSize: '10px', color: '#fff', fontWeight: 700, letterSpacing: 0.5 }}>
                PREMIUM
              </Typography>
            </Box>
          )}

          <CardContent sx={{ flexGrow: 1, p: 3 }}>
            <Box display="flex" alignItems="flex-start" justifyContent="space-between" mb={1.5}>
              <Box>
                <Chip
                  label={prefix === 'form' ? 'FORM PLUGIN' : product.type.toUpperCase()}
                  size="small"
                  sx={{
                    fontWeight: 600,
                    fontSize: '10px',
                    backgroundColor: prefix === 'form' ? '#f0fdf4' : '#eef2ff',
                    color: prefix === 'form' ? '#16a34a' : '#3858e9',
                    borderRadius: '6px',
                    height: '20px',
                    mb: 1
                  }}
                />
                <Typography variant="h6" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '16px', lineHeight: 1.4 }}>
                  {product.name}
                </Typography>
              </Box>
            </Box>

            <Typography variant="body2" sx={{ color: '#50575e', fontSize: '13px', lineHeight: 1.5, mb: 2 }}>
              {prefix === 'form'
                ? `Capture and map data efficiently using ${product.name}.`
                : `Seamlessly connect and sync data with ${product.name}.`}
            </Typography>

            <Box display="flex" alignItems="center" gap={1}>
              <Box
                sx={{
                  width: 8,
                  height: 8,
                  borderRadius: '50%',
                  backgroundColor: product.status === 'active' ? '#3858e9' : product.status === 'inactive' ? '#f39c12' : '#e74c3c'
                }}
              />
              <Typography variant="caption" sx={{ fontWeight: 600, color: '#50575e', textTransform: 'uppercase', letterSpacing: 0.5, fontSize: '11px' }}>
                {product.status === 'active' ? 'Active' : product.status === 'inactive' ? 'Inactive' : 'Not Installed'}
              </Typography>
            </Box>
          </CardContent>

          <CardActions sx={{ p: 2, pt: 0 }}>
            <Tooltip
              title={isPremium ? "Upgrade to Premium to enable this feature" : ""}
              arrow
              placement="top"
            >
              <span style={{ width: '100%' }}>
                <Button
                  variant={actionType === 'configure' ? 'contained' : 'outlined'}
                  fullWidth
                  disabled={isPremium}
                  startIcon={!isPremium && icon}
                  sx={{
                    textTransform: 'none',
                    fontWeight: 600,
                    borderRadius: '8px',
                    py: 1,
                    fontSize: '13px',
                    boxShadow: 'none',
                    backgroundColor: actionType === 'configure' ? '#3858e9' : 'transparent',
                    borderColor: actionType === 'configure' ? '#3858e9' : '#eaedf2',
                    color: actionType === 'configure' ? '#fff' : '#1d2327',
                    '&:hover': {
                      backgroundColor: actionType === 'configure' ? '#2945ba' : '#f8fafc',
                      borderColor: actionType === 'configure' ? '#2945ba' : '#eaedf2',
                      boxShadow: 'none',
                    },
                    '&.Mui-disabled': {
                      backgroundColor: '#f8fafc',
                      borderColor: '#eaedf2',
                      color: '#9ca3af'
                    }
                  }}
                  onClick={() => handlePluginAction(product)}
                >
                  {isPremium ? 'Premium Only' : label}
                </Button>
              </span>
            </Tooltip>
          </CardActions>
        </Card>
      </Box>
    );
  };

  return (
    <Box>
      <Box
        sx={{
          display: 'flex',
          justifyContent: 'space-between',
          alignItems: 'center',
          flexWrap: 'wrap',
          gap: 2,
          mb: 4,
          mt: 1
        }}
      >
        <Box
          sx={{
            display: 'flex',
            backgroundColor: '#f8fafc',
            border: '1px solid #eaedf2',
            padding: '4px',
            borderRadius: '10px',
            gap: 0.5
          }}
        >
          {categories.map((cat) => (
            <Button
              key={cat}
              onClick={() => setSelectedCategory(cat)}
              sx={{
                backgroundColor: selectedCategory === cat ? '#ffffff' : 'transparent',
                color: selectedCategory === cat ? '#1d2327' : '#50575e',
                fontWeight: 600,
                borderRadius: '6px',
                textTransform: 'none',
                px: 3,
                py: 0.75,
                fontSize: '13px',
                boxShadow: selectedCategory === cat ? '0 1px 3px rgba(0,0,0,0.05)' : 'none',
                transition: 'all 0.2s ease',
                '&:hover': {
                  backgroundColor: selectedCategory === cat ? '#ffffff' : '#f1f5f9',
                },
              }}
            >
              {cat}
            </Button>
          ))}
        </Box>
        <TextField
          size="small"
          placeholder="Search extensions..."
          value={searchText}
          onChange={(e) => setSearchText(e.target.value)}
          InputProps={{
            startAdornment: (
              <InputAdornment position="start">
                <SearchIcon sx={{ color: '#50575e', fontSize: 18 }} />
              </InputAdornment>
            ),
          }}
          sx={{
            width: { xs: '100%', sm: '280px' },
            '& .MuiOutlinedInput-root': {
              borderRadius: '8px',
              backgroundColor: '#fff',
              '& fieldset': { borderColor: '#eaedf2' },
              '&:hover fieldset': { borderColor: '#cbd5e1' },
              '&.Mui-focused fieldset': { borderColor: '#3858e9', borderWidth: '1px' },
            },
            '& .MuiInputBase-input': {
              fontSize: '13px',
              py: 1
            }
          }}
        />
      </Box>

      {loading && (
        <Box sx={{ display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', minHeight: '300px', gap: 2 }}>
          <CircularProgress size={40} sx={{ color: '#3858e9' }} />
          <Typography variant="body1" sx={{ color: '#666', fontWeight: 500 }}>Fetching latest integrations...</Typography>
        </Box>
      )}

      {!loading && (
        <Box display="flex" flexDirection="column" gap={5}>

          {/* CRM & HelpDesk Section */}
          {filteredProducts.filter(p => ['crm', 'helpdesk'].includes(p.type?.toLowerCase())).length > 0 && (
            <Box>
              <Typography variant="h6" sx={{ fontWeight: 600, color: '#1d2327', mb: 2.5, display: 'flex', alignItems: 'center', gap: 1.5, fontSize: '16px' }}>
                <Box sx={{ backgroundColor: '#eef2ff', p: 1, borderRadius: '8px', display: 'flex' }}>
                  <HubIcon sx={{ color: '#3858e9', fontSize: 20 }} />
                </Box>
                CRM & HelpDesk Integrations
              </Typography>
              <Box sx={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(300px, 1fr))', gap: 3 }}>
                {filteredProducts.filter(p => ['crm', 'helpdesk'].includes(p.type?.toLowerCase())).map((product, index) =>
                  renderCard(product, index, 'crm')
                )}
              </Box>
            </Box>
          )}

          {/* Forms Section */}
          {filteredProducts.filter(p => p.type?.toLowerCase() === 'forms').length > 0 && (
            <Box>
              <Typography variant="h6" sx={{ fontWeight: 600, color: '#1d2327', mb: 2.5, display: 'flex', alignItems: 'center', gap: 1.5, fontSize: '16px' }}>
                <Box sx={{ backgroundColor: '#f0fdf4', p: 1, borderRadius: '8px', display: 'flex' }}>
                  <DescriptionIcon sx={{ color: '#16a34a', fontSize: 20 }} />
                </Box>
                Internal Forms & Capture
              </Typography>
              <Box sx={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(300px, 1fr))', gap: 3 }}>
                {filteredProducts.filter(p => p.type?.toLowerCase() === 'forms').map((product, index) =>
                  renderCard(product, index, 'form')
                )}
              </Box>
            </Box>
          )}

          {filteredProducts.length === 0 && (
            <Box textAlign="center" py={8} sx={{ backgroundColor: '#fafafa', borderRadius: '20px', border: '1px dashed #e0e0e0' }}>
              <Typography variant="h6" sx={{ color: '#50575e', fontWeight: 600, fontSize: '16px' }}>No integrations found matching your search.</Typography>
              <Button
                variant="text"
                onClick={() => { setSearchText(''); setSelectedCategory('All'); }}
                sx={{ mt: 1, textTransform: 'none', color: '#3858e9', fontWeight: 600, fontSize: '13px' }}
              >
                Clear all filters
              </Button>
            </Box>
          )}
        </Box>
      )}

      <Snackbar open={snackOpen} autoHideDuration={4000} onClose={() => setSnackOpen(false)} anchorOrigin={{ vertical: 'top', horizontal: 'right' }}>
        <Alert onClose={() => setSnackOpen(false)} severity={snackSeverity as any} sx={{ width: '100%', borderRadius: '12px', boxShadow: '0 8px 16px rgba(0,0,0,0.1)' }}>
          {snackMessage}
        </Alert>
      </Snackbar>
    </Box>
  );
};

export default Marketplace;