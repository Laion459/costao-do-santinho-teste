// ** MUI Imports
import Card from '@mui/material/Card'
import Grid from '@mui/material/Grid'
import Button from '@mui/material/Button'
import Typography from '@mui/material/Typography'
import CardHeader from '@mui/material/CardHeader'
import CardContent from '@mui/material/CardContent'
import Box from '@mui/material/Box'

// ** Next Imports
import Link from 'next/link'

const Home = () => {
  return (
    <Grid container spacing={6}>
      <Grid item xs={12}>
        <Card>
          <CardHeader title='Costão do Santinho — Painel' />
          <CardContent>
            <Typography sx={{ mb: 4 }}>
              Gestão de <strong>categorias de produto</strong> e <strong>produtos</strong>, integrada à API Laravel do case
              técnico.
            </Typography>
            <Box sx={{ display: 'flex', flexWrap: 'wrap', gap: 2 }}>
              <Button component={Link} href='/categories/' variant='contained' color='primary'>
                Categorias
              </Button>
              <Button component={Link} href='/products/' variant='contained' color='secondary'>
                Produtos
              </Button>
            </Box>
          </CardContent>
        </Card>
      </Grid>
      <Grid item xs={12} md={6}>
        <Card>
          <CardHeader title='Template StarterKit (Sneat)' />
          <CardContent>
            <Typography sx={{ mb: 2 }}>
              Este frontend utiliza o Next.js StarterKit fornecido no case (MUI, layout vertical/horizontal, ACL e login
              mock JWT).
            </Typography>
            <Typography variant='body2' color='text.secondary'>
              Use <strong>admin@sneat.com</strong> / <strong>admin</strong> para entrar como administrador.
            </Typography>
          </CardContent>
        </Card>
      </Grid>
    </Grid>
  )
}

export default Home
