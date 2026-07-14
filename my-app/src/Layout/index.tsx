import React from 'react';
import { useDispatch, useSelector } from 'react-redux';
import { Tabs, Tab, Card, Box, Typography, Avatar } from '@mui/material';
import FormManagement from '../Components/FormManagement';
import Configuration from '../Components/Configuration';
import DataBuckets from '../Components/DataBucket';
import UserSync from '../Components/UserSync';
import WooCommerceSync from '../Components/WooCommerceSync';
import Settings from '../Components/Settings';
import Marketplace from '../Components/Marketplace';
import BuiltInForms from '../Components/BuiltInForms';
import { setTab } from '../Store/Slice/layoutSlice';

// Icons
import DescriptionIcon from '@mui/icons-material/Description';
import HistoryIcon from '@mui/icons-material/History';
import GroupIcon from '@mui/icons-material/Group';
import ShoppingCartIcon from '@mui/icons-material/ShoppingCart';
import SchemaIcon from '@mui/icons-material/Schema';
import SettingsIcon from '@mui/icons-material/Settings';
import StorefrontIcon from '@mui/icons-material/Storefront';
import HubIcon from '@mui/icons-material/Hub';
import NotificationDisplayer from '../Components/Common/NotificationDisplayer';

const Layout: React.FC = () => {
  const tabValue = useSelector((state: any) => state.tabs.activeTab);
  const userSyncBucket = useSelector((state: any) => state.config.userSyncBucket);
  const dispatch = useDispatch();

  const isHelpdesk = userSyncBucket === 'Helpdesk_DataBucket';
  const bucketTerm = isHelpdesk ? 'Helpdesk' : 'CRM';

  const handleChange = (_event: React.SyntheticEvent, newValue: number) => {
    dispatch(setTab(newValue));

    const tabSlugs: { [key: number]: string } = {
      0: 'crm-connector-plus',
      1: 'crm-connector-plus-log',
      2: 'crm-connector-plus-user-sync',
      3: 'crm-connector-plus-woo-sync',
      4: 'crm-connector-plus-configuration',
      5: 'crm-connector-plus-settings',
      6: 'crm-connector-plus-marketplace',
      7: 'crm-connector-plus-form-editor'
    };

    const slug = tabSlugs[newValue];
    if (slug) {
      const adminUrl = (window as any).smack_ccp_data?.admin_url || '/wp-admin/';
      window.location.href = `${adminUrl}admin.php?page=${slug}`;
    }
  };

  return (
    <div style={{
      backgroundColor: '#f4f6f8',
      minHeight: '100vh',
      display: 'flex',
      flexDirection: 'row',
      width: '100%',
      margin: 0,
      padding: 0,
      boxSizing: 'border-box',
      fontFamily: 'var(--font-sans), system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
      overflowX: 'hidden'
    }}>
      {/* Sidebar Navigation Section */}
      <Box sx={{
        width: '260px',
        minWidth: '260px',
        backgroundColor: '#ffffff',
        borderRight: '1px solid #eaedf2',
        display: 'flex',
        flexDirection: 'column',
        padding: '24px 16px',
        boxSizing: 'border-box',
        minHeight: '100vh',
        position: { md: 'sticky' },
        top: 0,
        zIndex: 10
      }}>
        {/* Branding */}
        <Box sx={{ mb: 4, px: 2, display: 'flex', alignItems: 'center', gap: 1.5 }}>
          <Box sx={{ width: 36, height: 36, borderRadius: '8px', backgroundColor: '#3858e9', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#fff', fontWeight: 'bold', fontSize: '18px' }}>
            C
          </Box>
          <Box>
            <Typography variant="h6" sx={{ fontWeight: 600, color: '#1d2327', lineHeight: 1.4, fontSize: '16px' }}>
              CRM Connector
            </Typography>
            <Typography variant="body2" sx={{ color: '#50575e', fontSize: '13px' }}>
              Integration Settings
            </Typography>
          </Box>
        </Box>

        <Tabs
          value={tabValue}
          onChange={handleChange}
          orientation="vertical"
          variant="standard"
          sx={{
            '& .MuiTabs-indicator': {
              display: 'none',
            },
            '& .MuiTabs-flexContainer': {
              gap: '4px',
            }
          }}
        >
          <Tab
            icon={<DescriptionIcon sx={{ fontSize: 20 }} />}
            iconPosition="start"
            label="Forms"
            sx={tabStyles(tabValue === 0)}
          />
          <Tab
            icon={<HistoryIcon sx={{ fontSize: 20 }} />}
            iconPosition="start"
            label="Log"
            sx={tabStyles(tabValue === 1)}
          />
          <Tab
            icon={<GroupIcon sx={{ fontSize: 20 }} />}
            iconPosition="start"
            label="User Sync"
            sx={tabStyles(tabValue === 2)}
          />
          <Tab
            icon={<ShoppingCartIcon sx={{ fontSize: 20 }} />}
            iconPosition="start"
            label="WooCommerce Sync"
            sx={tabStyles(tabValue === 3)}
          />
          <Tab
            icon={<SchemaIcon sx={{ fontSize: 20 }} />}
            iconPosition="start"
            label="Configuration"
            sx={tabStyles(tabValue === 4)}
          />
          <Tab
            icon={<SettingsIcon sx={{ fontSize: 20 }} />}
            iconPosition="start"
            label="Settings"
            sx={tabStyles(tabValue === 5)}
          />
          <Tab
            icon={<StorefrontIcon sx={{ fontSize: 20 }} />}
            iconPosition="start"
            label="Marketplace"
            sx={tabStyles(tabValue === 6)}
          />
          <Tab
            icon={<DescriptionIcon sx={{ fontSize: 20 }} />}
            iconPosition="start"
            label="Form Builder"
            sx={tabStyles(tabValue === 7)}
          />
        </Tabs>
      </Box>

      {/* Main Content Section */}
      <Box sx={{ flex: 1, display: 'flex', flexDirection: 'column', minWidth: 0 }}>
        <Box sx={{ padding: '22px 28px 60px', width: '100%', boxSizing: 'border-box' }}>

          <Box sx={{
            width: '100%',
            mb: 4,
            display: 'flex',
            flexDirection: 'column',
            gap: 0.5
          }}>
            <Typography variant="h6" sx={{
              fontWeight: 600,
              color: '#1d2327',
              fontSize: '20px',
              lineHeight: 1.3,
              letterSpacing: 'normal',
              mb: 0.25
            }}>
              {tabValue === 0 && "Form Integrations"}
              {tabValue === 1 && "Synchronization Logs"}
              {tabValue === 2 && "WP User Synchronization"}
              {tabValue === 3 && "WooCommerce Sync"}
              {tabValue === 4 && "Configuration"}
              {tabValue === 5 && "Settings"}
              {tabValue === 6 && "Extension Marketplace"}
              {tabValue === 7 && "Form Builder"}
            </Typography>
            <Typography variant="body2" sx={{ color: '#50575e', fontWeight: 400, fontSize: '13px', lineHeight: 1.5 }}>
              {tabValue === 0 && "Connect your website's contact forms to your CRM to capture leads automatically."}
              {tabValue === 1 && "Monitor your data flow. Check which records reached the CRM/Helpdesk and fix any errors."}
              {tabValue === 2 && `Sync your WordPress User database. Map your Customers or Subscribers to ${isHelpdesk ? 'Helpdesk Tickets' : 'CRM Contacts'}.`}
              {tabValue === 3 && "E-commerce integration to sync your Orders, Customers, and Products in real-time."}
              {tabValue === 4 && "Manage your API credentials, active connections, and external provider authentications."}
              {tabValue === 5 && "Manage your plugin license, global configuration, and default settings."}
              {tabValue === 6 && "Expand your plugin's capabilities with powerful add-ons and third-party integrations."}
              {tabValue === 7 && "Design your built-in Lead and Contact forms independently. Customize fields, layout, and styles — then connect them to a CRM in the Forms tab."}
            </Typography>
            <Typography variant="caption" sx={{ color: '#6c757d', fontStyle: 'italic', mt: 0.5, display: 'none', fontSize: '12px', lineHeight: 1.5 }}>
              {tabValue === 0 && "Tip: Use the 'Add Form' button to start mapping a new form provider like Gravity Forms or CF7."}
              {tabValue === 1 && "Tip: Failed records can be re-synced individually or in bulk from the actions menu."}
              {tabValue === 2 && `Tip: You can choose to sync users as ${isHelpdesk ? "'Tickets'" : "'Leads' or 'Contacts'"} based on your ${bucketTerm} structure.`}
              {tabValue === 3 && "Tip: Enable auto-sync to ensure every new order is immediately sent to your CRM/Helpdesk."}
              {tabValue === 4 && "Tip: Add your CRM or Helpdesk provider here to enable data synchronization."}
              {tabValue === 5 && "Tip: Make sure your license is active to receive updates and premium support."}
              {tabValue === 6 && "Tip: Browse our premium extensions to unlock advanced field mapping and automation."}
              {tabValue === 7 && "Tip: Save your form design here first, then go to the Forms tab to connect it to your CRM and map fields."}
            </Typography>
          </Box>

          <Box
            sx={{
              minHeight: '500px',
              overflow: 'visible !important'
            }}
          >
            <TabPanel value={tabValue} index={0}><FormManagement /></TabPanel>
            <TabPanel value={tabValue} index={1}><DataBuckets /></TabPanel>
            <TabPanel value={tabValue} index={2}><UserSync /></TabPanel>
            <TabPanel value={tabValue} index={3}><WooCommerceSync /></TabPanel>
            <TabPanel value={tabValue} index={4}><Configuration /></TabPanel>
            <TabPanel value={tabValue} index={5}><Settings /></TabPanel>
            <TabPanel value={tabValue} index={6}><Marketplace /></TabPanel>
            <TabPanel value={tabValue} index={7}><BuiltInForms /></TabPanel>
          </Box>
        </Box>
      </Box>
      <NotificationDisplayer />
    </div>
  );
};

const tabStyles = (isActive: boolean) => ({
  textTransform: 'none',
  fontSize: '14px',
  fontWeight: isActive ? 600 : 500,
  minHeight: '44px',
  padding: '10px 16px',
  borderRadius: '8px',
  color: isActive ? '#1e293b' : '#64748b',
  backgroundColor: isActive ? '#f1f5f9' : 'transparent',
  border: 'none',
  transition: 'all 0.2s ease',
  marginRight: 0,
  display: 'flex',
  flexDirection: 'row',
  justifyContent: 'flex-start',
  alignItems: 'center',
  textAlign: 'left',
  width: '100%',
  maxWidth: '100%',
  '&:hover': {
    backgroundColor: isActive ? '#f1f5f9' : '#f8fafc',
    color: '#1e293b',
    '& .MuiTab-iconWrapper': {
      color: isActive ? '#3858e9' : '#64748b'
    }
  },
  '&.Mui-selected': {
    color: '#1e293b',
  },
  '& .MuiTab-iconWrapper': {
    marginRight: '12px',
    marginBottom: '0 !important',
    fontSize: '20px',
    color: isActive ? '#3858e9' : '#94a3b8',
    transition: 'color 0.2s ease'
  }
});

interface TabPanelProps {
  children?: React.ReactNode;
  value: number;
  index: number;
}

const TabPanel: React.FC<TabPanelProps> = ({ children, value, index }) => {
  return (
    <div
      role="tabpanel"
      hidden={value !== index}
      id={`tabpanel-${index}`}
      aria-labelledby={`tab-${index}`}
      aria-hidden={value !== index}
    >
      {value === index && <div>{children}</div>}
    </div>
  );
};

export default Layout;
