import { useState, useEffect } from 'react';
import { Box, Typography, Card, FormControl, Select, MenuItem, TextField, FormControlLabel, Radio, RadioGroup, Button, Tabs, Tab, Grid } from '@mui/material';
import { SelectChangeEvent } from '@mui/material/Select';
import axios from 'axios';
import { useDispatch, useSelector } from 'react-redux';
import { setFormRender, setAddOnFields } from '../../../Store/Slice/formSlice';
import { Snackbar, Alert } from '@mui/material';

declare const smack_ccp_data: {
  ajax_url: string;
  nonce: string;
  admin_page_url: string;
  imagePath: string;
  callback_url: string;
} | undefined;

export default function AddForm() {
  const dispatch = useDispatch();

  const [credentialsData, setCredentialsData] = useState<{ crm: any[]; helpdesk: any[] }>({
    crm: [],
    helpdesk: []
  });
  const [snackOpen, setSnackOpen] = useState(false);
  const [snackMessage, setSnackMessage] = useState('');
  const [snackSeverity, setSnackSeverity] = useState<'success' | 'error'>('success');
  const storeFormData = useSelector((state: any) => state.form.formData);
  console.log('storeFormData', 'color: #00b300', storeFormData);
  const [tabIndex, setTabIndex] = useState(0);
  const [pluginList, setPluginList] = useState<string[]>([]);
  const [formList, setFormList] = useState<string[]>([]);
  const [modulesList, setModulesList] = useState<any[]>([]);

  useEffect(() => {
    if (storeFormData && Object.keys(storeFormData).length > 0) {
      // 1. Determine the plugin first if we need to fetch the form list
      let pluginToUse = storeFormData.third_party_plugin || "";
      if (!pluginToUse && storeFormData.form_type === 'thirdparty' && storeFormData.shortcode) {
        const sc = storeFormData.shortcode;
        if (sc.includes('contact-form-7')) pluginToUse = 'Contact Form 7';
        else if (sc.includes('gravityform')) pluginToUse = 'Gravity Form';
        else if (sc.includes('ninja_form')) pluginToUse = 'Ninja Form';
        else if (sc.includes('wpforms')) pluginToUse = 'WP Forms';
        else if (sc.includes('quform')) pluginToUse = 'Qu Forms';
        else if (sc.includes('elementor_form')) pluginToUse = 'Elementor Form';
      }

      if (pluginToUse) {
        handleFormList(pluginToUse);
      }

      // 2. Update the form data state
      setFormData((prev) => {
        const updated = { ...prev };

        // Loop over each key in our local formData state
        (Object.keys(prev) as (keyof typeof prev)[]).forEach((key) => {
          if (storeFormData[key] !== undefined && storeFormData[key] !== null) {
            (updated as any)[key] = storeFormData[key];
          }
        });

        // Special manual mappings
        if (storeFormData.credential_id) {
          updated.credentials_id = storeFormData.credential_id.toString();
        }
        if (storeFormData.credential_name) {
          updated.Credentials = storeFormData.credential_name;
        }
        if (storeFormData.module) {
          updated.module_type = storeFormData.module;
        }
        if (storeFormData.duplicate_handling) {
          updated.duplicate_handling = storeFormData.duplicate_handling;
        }
        if (storeFormData.lead_owner) {
          updated.lead_owner = storeFormData.lead_owner;
        }
        if (storeFormData.third_party_form_id) {
          updated.FormList = storeFormData.third_party_form_id.toString();
          updated.third_party_form_id = storeFormData.third_party_form_id.toString();
        }

        if (storeFormData.provider_type) {
          updated.syncOption = storeFormData.provider_type.toUpperCase() === 'CRM' ? 'CRM' : 'Helpdesk';
        }

        if (pluginToUse) {
          updated.plugin = pluginToUse;
        }

        return updated;
      });
    }
  }, [storeFormData]);
  const [formData, setFormData] = useState({
    form_type: '',
    form_name: '',
    syncOption: 'CRM',
    Credentials: '',
    credentials_id: '',
    FormList: '',
    third_party_form_id: '',
    form: '',
    form_id: '',
    module_type: '',
    duplicate_handling: 'Overwrite',
    lead_owner: 'Admin',
    mandatoryFields: '',
    plugin: ''
  });

  const handleTabChange = (_: any, newValue: number) => {
    setTabIndex(newValue);
    const syncOption = newValue === 0 ? 'CRM' : 'Helpdesk';
    setFormData(prev => ({ ...prev, syncOption }));
  };

  const handleSelectChange = (e: SelectChangeEvent<string>) => {
    const { name, value } = e.target;

    if (name === 'form_type' && value.startsWith('default_')) {
      let mod = value.replace('default_', '');
      if (mod === 'lead') mod = 'Leads';
      if (mod === 'contact') mod = 'Contacts';
      setFormData(prev => ({ ...prev, [name]: value, module_type: mod }));
    } else {
      setFormData(prev => {
        const updated = { ...prev, [name]: value };
        console.log('Updated Form Data:', updated);
        return updated;
      });
    }
  };

  const handleInputChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const { name, value } = e.target;
    setFormData(prev => {
      const updated = { ...prev, [name]: value };
      console.log('Updated Form Data:', updated);
      return updated;
    });
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    console.log('Submitted Form Data:', formData);
  };

  const handleSync = async () => {
    const formData = new FormData();
    formData.append("action", "smack_ccp_get_credentials_by_provider_type");
    formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");

    try {
      const response = await axios({
        url: smack_ccp_data?.ajax_url,
        method: "post",
        data: formData,
        headers: { "Content-Type": "multipart/form-data" },
      });

      if (response.data.success) {
        const data = response.data.data;
        setCredentialsData({
          crm: data.crm || [],
          helpdesk: data.helpdesk || []
        });
      }
    } catch (error) {
      console.error("Error during AJAX call:", error);
    }
  };

  const fetchModules = async (credentialId: string) => {
    if (!credentialId) return;
    const formData = new FormData();
    formData.append("action", "smack_ccp_get_modules_by_provider");
    formData.append("credential_id", credentialId);
    formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");

    try {
      const response = await axios({
        url: smack_ccp_data?.ajax_url,
        method: "post",
        data: formData,
        headers: { "Content-Type": "multipart/form-data" },
      });

      if (response.data?.success) {
        setModulesList(response.data.data || []);
      } else {
        setModulesList([]);
      }
    } catch (error) {
      console.error("Error fetching modules:", error);
      setModulesList([]);
    }
  };

  const handlePluginList = async () => {
    const formData = new FormData();
    formData.append("action", "smack_ccp_get_installed_form_plugins");
    formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");

    try {
      const response = await axios({
        url: smack_ccp_data?.ajax_url,
        method: "post",
        data: formData,
        headers: { "Content-Type": "multipart/form-data" },
      });

      const plugins = response.data?.data?.plugins || [];

      const names = plugins.map((plugin: any) => plugin.name);
      setPluginList(names);
    } catch (error) {
      console.error("Plugin fetch error:", error);
      setPluginList([]);
    }
  };

  const handleFormList = async (pluginName: string) => {
    const formData = new FormData();
    formData.append("action", "smack_ccp_get_forms_by_plugin");
    formData.append("plugin", pluginName);
    formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");

    try {
      const response = await axios({
        url: smack_ccp_data?.ajax_url,
        method: "post",
        data: formData,
        headers: { "Content-Type": "multipart/form-data" },
      });
      const forms = response.data?.data?.forms || [];
      // Store the full objects instead of just names to avoid rendering issues and to keep IDs
      setFormList(forms);
    } catch (error) {
      console.error("Form list fetch error:", error);
      setFormList([]);
    }
  };

  const handleSaveMapping = async () => {
    const saveData = new FormData();
    saveData.append("action", "smack_ccp_handle_form_save");

    saveData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");

    Object.entries(formData).forEach(([key, value]) => {
      saveData.append(key, value);
    });

    try {
      const response = await axios({
        url: smack_ccp_data?.ajax_url,
        method: "post",
        data: saveData,
        headers: { "Content-Type": "multipart/form-data" },
      });

      if (response.data?.success) {
        setSnackMessage(response.data?.data?.message || response.data?.message || 'Form saved successfully!');
        setSnackOpen(true);
        dispatch(setAddOnFields(response.data?.data || response.data));
        dispatch(setFormRender("MappingSection"));
      } else {
        setSnackMessage(response.data?.data?.message || response.data?.message || 'Something went wrong. Please try again.');
        setSnackSeverity('error');
        setSnackOpen(true);
      }

    } catch (error) {
      console.error("Error saving form mapping:", error);
    }
  };

  useEffect(() => {
    handleSync();
    handlePluginList();
  }, []);



  return (
    <>

      <Box sx={{ width: '100%', overflowX: 'hidden' }}>
        <Box component="form" onSubmit={handleSubmit} sx={{ p: '8px' }}>

          <Box sx={{ display: 'flex', alignItems: 'center', mb: 2, gap: 1.5 }}>
            <Box sx={{ width: 32, height: 32, borderRadius: '50%', backgroundColor: '#3858e9', color: '#ffffff', display: 'flex', alignItems: 'center', justifyContent: 'center', fontWeight: 600, fontSize: '13px' }}>1</Box>
            <Typography variant="h6" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '16px', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
              Form Configuration
            </Typography>
          </Box>

          <Card elevation={0} sx={{ p: 4, mb: 5, borderRadius: '12px', border: '1px solid #eaedf2', backgroundColor: '#ffffff' }}>
            <Grid container spacing={3}>
              {/* Form Type */}
              <Grid size={{ xs: 12, md: 6 }}>
                <Typography variant="body2" sx={{ fontWeight: 600, color: '#1d2327', mb: 1, ml: 0.5, fontSize: '13px' }}>
                  Form Type
                </Typography>
                <FormControl fullWidth>
                  <Select
                    name="form_type"
                    value={formData.form_type}
                    onChange={handleSelectChange}
                    displayEmpty
                    sx={{
                      height: '40px',
                      borderRadius: '8px',
                      fontSize: '13px',
                      backgroundColor: '#ffffff',
                      '& .MuiOutlinedInput-notchedOutline': { borderColor: '#eaedf2' },
                      '&:hover .MuiOutlinedInput-notchedOutline': { borderColor: '#cbd5e1' },
                      '&.Mui-focused .MuiOutlinedInput-notchedOutline': { borderColor: '#3858e9', borderWidth: '1px' }
                    }}
                  >
                    <MenuItem value="" disabled>Select Form Type</MenuItem>
                    <MenuItem value="default_lead">Built-in Lead Form</MenuItem>
                    <MenuItem value="default_contact">Built-in Contact Form</MenuItem>
                    <MenuItem value="thirdparty">Third-Party Form</MenuItem>
                  </Select>
                </FormControl>
              </Grid>

              {/* Title */}
              <Grid size={{ xs: 12, md: 6 }}>
                <Typography variant="body2" sx={{ fontWeight: 600, color: '#1d2327', mb: 1, ml: 0.5, fontSize: '13px' }}>
                  Form Title
                </Typography>
                <TextField
                  fullWidth
                  name="form_name"
                  placeholder="Enter a descriptive name for this form"
                  value={formData.form_name}
                  onChange={handleInputChange}
                  InputProps={{
                    sx: {
                      height: '40px',
                      borderRadius: '8px',
                      fontSize: '13px',
                      backgroundColor: '#ffffff',
                      '& .MuiOutlinedInput-notchedOutline': { borderColor: '#eaedf2' },
                      '&:hover .MuiOutlinedInput-notchedOutline': { borderColor: '#cbd5e1' },
                      '&.Mui-focused .MuiOutlinedInput-notchedOutline': { borderColor: '#3858e9', borderWidth: '1px' }
                    }
                  }}
                />
              </Grid>

              {/* Sync Option */}
              <Grid size={{ xs: 12 }}>
                <Typography variant="body2" sx={{ fontWeight: 600, color: '#1d2327', mb: 1, ml: 0.5, fontSize: '13px' }}>
                  Integration Destination
                </Typography>
                <Box sx={{
                  p: 1.5,
                  borderRadius: '8px',
                  backgroundColor: '#f8fafc',
                  border: '1px solid #eaedf2',
                  display: 'inline-flex'
                }}>
                  <RadioGroup row name="syncOption" value={formData.syncOption} onChange={handleInputChange}>
                    <FormControlLabel
                      value="CRM"
                      control={<Radio sx={{ color: '#3858e9', '&.Mui-checked': { color: '#3858e9' } }} />}
                      label={<Typography sx={{ fontWeight: 600, fontSize: '13px', color: '#1d2327' }}>Sync to CRM</Typography>}
                    />
                    <FormControlLabel
                      value="Helpdesk"
                      control={<Radio sx={{ color: '#3858e9', '&.Mui-checked': { color: '#3858e9' } }} />}
                      label={<Typography sx={{ fontWeight: 600, fontSize: '13px', color: '#1d2327' }}>Sync to Helpdesk</Typography>}
                    />
                  </RadioGroup>
                </Box>
              </Grid>

              {/* Credentials Name */}
              <Grid size={{ xs: 12, md: 6 }}>
                <Typography variant="body2" sx={{ fontWeight: 600, color: '#1d2327', mb: 1, ml: 0.5, fontSize: '13px' }}>
                  Connect to Credentials
                </Typography>
                <FormControl fullWidth>
                  <Select
                    name="Credentials"
                    value={formData.credentials_id}
                    onChange={(e) => {
                      const selectedId = e.target.value;
                      const sourceList =
                        formData.syncOption === 'CRM'
                          ? credentialsData.crm
                          : credentialsData.helpdesk;

                      const selectedItem = sourceList.find((item) => item.id === selectedId);

                      setFormData((prev) => ({
                        ...prev,
                        Credentials: selectedItem?.name.replace(/\\+"/g, '"') || '',
                        credentials_id: selectedId,
                      }));
                      fetchModules(selectedId);
                    }}
                    sx={{
                      height: '40px',
                      borderRadius: '8px',
                      fontSize: '13px',
                      backgroundColor: '#ffffff',
                      '& .MuiOutlinedInput-notchedOutline': { borderColor: '#eaedf2' },
                      '&:hover .MuiOutlinedInput-notchedOutline': { borderColor: '#cbd5e1' },
                      '&.Mui-focused .MuiOutlinedInput-notchedOutline': { borderColor: '#3858e9', borderWidth: '1px' }
                    }}
                    displayEmpty
                  >
                    {
                      (formData.syncOption === 'CRM'
                        ? credentialsData.crm
                        : credentialsData.helpdesk
                      ).length === 0 ? (
                        <MenuItem disabled value="">
                          No options available
                        </MenuItem>
                      ) : (
                        (formData.syncOption === 'CRM'
                          ? credentialsData.crm
                          : credentialsData.helpdesk
                        ).map((item) => (
                          <MenuItem key={item.id} value={item.id}>
                            {item.name.replace(/\\+"/g, '"')}
                          </MenuItem>
                        ))
                      )
                    }
                  </Select>
                </FormControl>
              </Grid>

              {/* Conditional Fields for Thirdparty */}
              {formData.form_type === "thirdparty" && (
                <>
                  <Grid size={{ xs: 12, md: 6 }}>
                    <Typography variant="body2" sx={{ fontWeight: 600, color: '#1d2327', mb: 1, ml: 0.5, fontSize: '13px' }}>
                      Select Plugin
                    </Typography>
                    <FormControl fullWidth>
                      <Select
                        name="plugin"
                        value={formData.plugin}
                        onChange={(e) => {
                          const selectedPlugin = e.target.value;
                          setFormData((prev) => ({ ...prev, plugin: selectedPlugin }));
                          handleFormList(selectedPlugin);
                        }}
                        displayEmpty
                        sx={{
                          height: '40px',
                          borderRadius: '8px',
                          fontSize: '13px',
                          backgroundColor: '#ffffff',
                          '& .MuiOutlinedInput-notchedOutline': { borderColor: '#eaedf2' },
                          '&:hover .MuiOutlinedInput-notchedOutline': { borderColor: '#cbd5e1' },
                          '&.Mui-focused .MuiOutlinedInput-notchedOutline': { borderColor: '#3858e9', borderWidth: '1px' }
                        }}
                      >
                        {pluginList.length === 0 ? (
                          <MenuItem disabled value="">
                            No options available
                          </MenuItem>
                        ) : (
                          pluginList.map((name) => (
                            <MenuItem key={name} value={name}>
                              {name}
                            </MenuItem>
                          ))
                        )}
                      </Select>
                    </FormControl>
                  </Grid>

                  <Grid size={{ xs: 12, md: 6 }}>
                    <Typography variant="body2" sx={{ fontWeight: 600, color: '#1d2327', mb: 1, ml: 0.5, fontSize: '13px' }}>
                      Choose Source Form
                    </Typography>
                    <FormControl fullWidth>
                      <Select
                        name="FormList"
                        value={formData.FormList}
                        onChange={(e) =>
                          setFormData((prev) => ({ ...prev, FormList: e.target.value, third_party_form_id: e.target.value }))
                        }
                        sx={{
                          height: '40px',
                          borderRadius: '8px',
                          fontSize: '13px',
                          backgroundColor: '#ffffff',
                          '& .MuiOutlinedInput-notchedOutline': { borderColor: '#eaedf2' },
                          '&:hover .MuiOutlinedInput-notchedOutline': { borderColor: '#cbd5e1' },
                          '&.Mui-focused .MuiOutlinedInput-notchedOutline': { borderColor: '#3858e9', borderWidth: '1px' }
                        }}
                      >
                        {formList.length === 0 ? (
                          <MenuItem disabled value="">
                            No forms available
                          </MenuItem>
                        ) : (
                          formList.map((form: any) => (
                            <MenuItem key={form.id} value={form.id}>
                              {form.title || form.name}
                            </MenuItem>
                          ))
                        )}
                      </Select>
                    </FormControl>
                  </Grid>
                </>
              )}
            </Grid>
          </Card>
        </Box>

        {/* Module Selection */}
        <Box sx={{ p: '8px' }}>
          <Box sx={{ display: 'flex', alignItems: 'center', mb: 2, gap: 1.5 }}>
            <Box sx={{ width: 32, height: 32, borderRadius: '50%', backgroundColor: '#3858e9', color: '#ffffff', display: 'flex', alignItems: 'center', justifyContent: 'center', fontWeight: 600, fontSize: '13px' }}>2</Box>
            <Typography variant="h6" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '16px', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
              Module & Sync Rules
            </Typography>
          </Box>
          <Card elevation={0} sx={{ p: 4, mb: 4, borderRadius: '12px', border: '1px solid #eaedf2', backgroundColor: '#ffffff' }}>
            <Grid container spacing={3}>
              {/* Module */}
              <Grid size={{ xs: 12, md: 4 }}>
                <Typography variant="body2" sx={{ fontWeight: 600, color: '#1d2327', mb: 1, ml: 0.5, fontSize: '13px' }}>
                  Target Module
                </Typography>
                <FormControl fullWidth>
                  <Select
                    name="module_type"
                    value={formData.module_type}
                    onChange={handleSelectChange}
                    displayEmpty
                    sx={{
                      height: '40px',
                      borderRadius: '8px',
                      fontSize: '13px',
                      backgroundColor: '#ffffff',
                      '& .MuiOutlinedInput-notchedOutline': { borderColor: '#eaedf2' },
                      '&:hover .MuiOutlinedInput-notchedOutline': { borderColor: '#cbd5e1' },
                      '&.Mui-focused .MuiOutlinedInput-notchedOutline': { borderColor: '#3858e9', borderWidth: '1px' }
                    }}
                  >
                    <MenuItem value="" disabled>Select Module</MenuItem>
                    {modulesList.length > 0 ? (
                      modulesList.map((m: any) => (
                        <MenuItem key={m.name || m} value={m.name || m}>{m.label || m.name || m}</MenuItem>
                      ))
                    ) : (
                      formData.syncOption === 'CRM' ? (
                        [
                          <MenuItem key="Lead" value="Leads">Lead</MenuItem>,
                          <MenuItem key="Contact" value="Contacts">Contact</MenuItem>,
                          <MenuItem key="Opportunity" value="Opportunities">Opportunity</MenuItem>
                        ]
                      ) : (
                        [
                          <MenuItem key="Tickets" value="Tickets">Tickets</MenuItem>,
                          <MenuItem key="Contacts" value="Contacts">Contacts</MenuItem>,
                          <MenuItem key="Accounts" value="Accounts">Accounts</MenuItem>,
                        ]
                      )
                    )}
                  </Select>
                </FormControl>
              </Grid>

              {/* Duplicate Handling */}
              <Grid size={{ xs: 12, md: 4 }}>
                <Typography variant="body2" sx={{ fontWeight: 600, color: '#1d2327', mb: 1, ml: 0.5, fontSize: '13px' }}>
                  Duplicate Handling
                </Typography>
                <FormControl fullWidth>
                  <Select
                    name="duplicate_handling"
                    value={formData.duplicate_handling}
                    onChange={handleSelectChange}
                    sx={{
                      height: '40px',
                      borderRadius: '8px',
                      fontSize: '13px',
                      backgroundColor: '#ffffff',
                      '& .MuiOutlinedInput-notchedOutline': { borderColor: '#eaedf2' },
                      '&:hover .MuiOutlinedInput-notchedOutline': { borderColor: '#cbd5e1' },
                      '&.Mui-focused .MuiOutlinedInput-notchedOutline': { borderColor: '#3858e9', borderWidth: '1px' }
                    }}
                  >
                    <MenuItem value="Overwrite">Overwrite Existing</MenuItem>
                    <MenuItem value="Ignore">Ignore Duplicate</MenuItem>
                    <MenuItem value="Create New">Always Create New</MenuItem>
                  </Select>
                </FormControl>
              </Grid>

              {/* Assign to Lead Owner */}
              <Grid size={{ xs: 12, md: 4 }}>
                <Typography variant="body2" sx={{ fontWeight: 600, color: '#1d2327', mb: 1, ml: 0.5, fontSize: '13px' }}>
                  Assign to Owner
                </Typography>
                <FormControl fullWidth>
                  <Select
                    name="lead_owner"
                    value={formData.lead_owner}
                    onChange={handleSelectChange}
                    sx={{
                      height: '40px',
                      borderRadius: '8px',
                      fontSize: '13px',
                      backgroundColor: '#ffffff',
                      '& .MuiOutlinedInput-notchedOutline': { borderColor: '#eaedf2' },
                      '&:hover .MuiOutlinedInput-notchedOutline': { borderColor: '#cbd5e1' },
                      '&.Mui-focused .MuiOutlinedInput-notchedOutline': { borderColor: '#3858e9', borderWidth: '1px' }
                    }}
                  >
                    <MenuItem value="Admin">Admin (Default)</MenuItem>
                    <MenuItem value="Sales Team">Sales Team</MenuItem>
                    <MenuItem value="Support">Support Department</MenuItem>
                  </Select>
                </FormControl>
              </Grid>
            </Grid>
          </Card>
        </Box>

        {/* Action Buttons */}
        <Box
          sx={{
            display: 'flex',
            justifyContent: 'space-between',
            alignItems: 'center',
            px: '8px',
            py: 4,
            mt: 2,
            borderTop: '1px solid #eaedf2'
          }}
        >
          <Button
            variant="outlined"
            onClick={() => dispatch(setFormRender(null))}
            sx={{
              px: 4,
              height: '40px',
              fontWeight: 600,
              fontSize: '13px',
              borderRadius: '8px',
              textTransform: 'none',
              color: '#50575e',
              borderColor: '#eaedf2',
              '&:hover': { borderColor: '#3858e9', color: '#3858e9', backgroundColor: '#f8fafc' }
            }}
          >
            Cancel & Go Back
          </Button>
          <Button
            type="submit"
            onClick={() => handleSaveMapping()}
            variant="contained"
            sx={{
              px: 5,
              height: '40px',
              fontWeight: 600,
              fontSize: '13px',
              borderRadius: '8px',
              textTransform: 'none',
              backgroundColor: '#3858e9',
              boxShadow: 'none',
              '&:hover': { backgroundColor: '#2945ba', boxShadow: 'none' }
            }}
          >
            Continue to Mapping
          </Button>
        </Box>
      </Box>
      <Snackbar
        open={snackOpen}
        autoHideDuration={4000}
        onClose={() => setSnackOpen(false)}
        anchorOrigin={{ vertical: 'top', horizontal: 'right' }}
        sx={{ zIndex: 99999 }}
      >
        <Alert
          onClose={() => setSnackOpen(false)}
          severity={snackSeverity}
          sx={{ width: '100%' }}
        >
          {snackMessage}
        </Alert>
      </Snackbar>


    </>
  );
}
